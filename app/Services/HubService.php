<?php

namespace App\Services;

use App\Enums\BagStatus;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Bag;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\User;
use App\Support\DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nghiệp vụ khai thác tại bưu cục: nhập hàng, chia chọn theo hướng, đóng túi và giao túi lên xe.
 */
class HubService
{
    public function __construct(private readonly ShipmentService $shipments) {}

    /** Nhập bưu gửi do bưu tá thu gom mang về bưu cục gốc. */
    public function receiveShipment(string $code, User $staff): Shipment
    {
        return DB::transaction(function () use ($code, $staff) {
            $shipment = Shipment::where('code', strtoupper(trim($code)))->lockForUpdate()->first();

            if (! $shipment) {
                throw new DomainException('Không tìm thấy bưu gửi '.$code.'.');
            }
            if ($shipment->status !== ShipmentStatus::PickedUp) {
                throw new DomainException("Bưu gửi {$shipment->code} không phải hàng thu gom đang chờ nhập.");
            }
            if ($shipment->origin_office_id !== $staff->office_id) {
                throw new DomainException("Bưu gửi {$shipment->code} thuộc bưu cục gốc khác.");
            }

            $shipment->update(['status' => ShipmentStatus::AtOffice, 'current_office_id' => $staff->office_id]);
            $this->shipments->log($shipment, 'Nhập kho '.$staff->office->name, $staff, $staff->office_id);

            return $shipment;
        });
    }

    /** Nhập một túi vừa được xe chở đến: mọi bưu gửi trong túi chuyển về bưu cục này. */
    public function receiveBag(Bag $bag, User $staff): Bag
    {
        return DB::transaction(function () use ($bag, $staff) {
            $bag = Bag::whereKey($bag->id)->lockForUpdate()->firstOrFail();

            if ($bag->destination_office_id !== $staff->office_id) {
                throw new DomainException('Túi này không gửi đến bưu cục của bạn.');
            }
            if ($bag->status !== BagStatus::Arrived) {
                throw new DomainException('Túi chưa đến nơi hoặc đã được nhập.');
            }

            $office = $staff->office;
            foreach ($bag->shipments()->lockForUpdate()->get() as $shipment) {
                $shipment->update(['status' => ShipmentStatus::AtOffice, 'current_office_id' => $office->id]);
                $this->shipments->log(
                    $shipment,
                    $shipment->isAtDestination() ? 'Đến bưu cục phát: '.$office->name : 'Nhập kho '.$office->name,
                    $staff,
                    $office->id,
                );
            }

            $bag->update(['status' => BagStatus::Received, 'received_at' => now()]);

            return $bag;
        });
    }

    /**
     * Chia chọn: nhóm bưu gửi đang nằm tại bưu cục theo điểm đến kế tiếp trên tuyến dự kiến.
     *
     * @return Collection<int|string, Collection<int, Shipment>> Khóa là id bưu cục kế tiếp, 'deliver' là phát tại chỗ.
     */
    public function sortingPlan(Office $office): Collection
    {
        return Shipment::query()
            ->with('destination')
            ->where('status', ShipmentStatus::AtOffice)
            ->where('current_office_id', $office->id)
            ->orderBy('predicted_delivery_at')
            ->get()
            ->groupBy(fn (Shipment $s) => $s->nextHopId() ?? 'deliver');
    }

    public function openBag(Office $office, int $destinationOfficeId, User $staff): Bag
    {
        if ($destinationOfficeId === $office->id) {
            throw new DomainException('Không thể đóng túi gửi về chính bưu cục này.');
        }

        return Bag::create([
            'code' => 'TUI'.now()->format('ymd').strtoupper(Str::random(4)),
            'origin_office_id' => $office->id,
            'destination_office_id' => $destinationOfficeId,
            'status' => BagStatus::Open,
            'created_by' => $staff->id,
        ]);
    }

    public function addToBag(Bag $bag, string $code, User $staff): Shipment
    {
        return DB::transaction(function () use ($bag, $code, $staff) {
            $bag = $this->lockOwnBag($bag, $staff);

            if ($bag->status !== BagStatus::Open) {
                throw new DomainException('Túi đã niêm phong, không thể thêm hàng.');
            }

            $shipment = Shipment::where('code', strtoupper(trim($code)))->lockForUpdate()->first();

            if (! $shipment || $shipment->status !== ShipmentStatus::AtOffice || $shipment->current_office_id !== $bag->origin_office_id) {
                throw new DomainException('Bưu gửi '.$code.' không nằm tại bưu cục này.');
            }
            if ($shipment->nextHopId() !== $bag->destination_office_id) {
                throw new DomainException("Bưu gửi {$shipment->code} không đi qua điểm đến của túi này (sai hướng chia chọn).");
            }

            $bag->shipments()->attach($shipment->id);
            $shipment->update(['status' => ShipmentStatus::InBag]);
            $this->shipments->log($shipment, 'Đóng vào túi '.$bag->code.' đi '.$bag->destination->name, $staff, $bag->origin_office_id);

            return $shipment;
        });
    }

    public function removeFromBag(Bag $bag, Shipment $shipment, User $staff): void
    {
        DB::transaction(function () use ($bag, $shipment, $staff) {
            $bag = $this->lockOwnBag($bag, $staff);

            if ($bag->status !== BagStatus::Open || ! $bag->shipments()->whereKey($shipment->id)->exists()) {
                throw new DomainException('Không thể lấy bưu gửi ra khỏi túi này.');
            }

            $bag->shipments()->detach($shipment->id);
            $shipment->update(['status' => ShipmentStatus::AtOffice]);
            $this->shipments->log($shipment, 'Lấy ra khỏi túi '.$bag->code, $staff, $bag->origin_office_id);
        });
    }

    public function sealBag(Bag $bag, User $staff): Bag
    {
        return DB::transaction(function () use ($bag, $staff) {
            $bag = $this->lockOwnBag($bag, $staff);

            if ($bag->status !== BagStatus::Open) {
                throw new DomainException('Túi đã được niêm phong.');
            }
            if (! $bag->shipments()->exists()) {
                throw new DomainException('Túi rỗng, chưa thể niêm phong.');
            }

            $bag->update(['status' => BagStatus::Sealed, 'sealed_at' => now()]);

            return $bag;
        });
    }

    /** Bàn giao túi đã niêm phong lên một chuyến xe đi đúng hướng. */
    public function handOver(Bag $bag, Trip $trip, User $staff): Bag
    {
        return DB::transaction(function () use ($bag, $trip, $staff) {
            $bag = $this->lockOwnBag($bag, $staff);
            $trip = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();

            if ($bag->status !== BagStatus::Sealed) {
                throw new DomainException('Chỉ bàn giao được túi đã niêm phong.');
            }
            if ($trip->status !== TripStatus::Scheduled) {
                throw new DomainException('Chuyến xe đã xuất bến.');
            }
            if ($trip->from_office_id !== $bag->origin_office_id || $trip->to_office_id !== $bag->destination_office_id) {
                throw new DomainException('Chuyến xe không chạy đúng hướng của túi.');
            }

            $bag->update(['status' => BagStatus::HandedOver, 'trip_id' => $trip->id]);

            return $bag;
        });
    }

    private function lockOwnBag(Bag $bag, User $staff): Bag
    {
        $locked = Bag::whereKey($bag->id)->lockForUpdate()->firstOrFail();

        if ($locked->origin_office_id !== $staff->office_id) {
            throw new DomainException('Túi này thuộc bưu cục khác.');
        }

        return $locked;
    }
}
