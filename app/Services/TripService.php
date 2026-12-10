<?php

namespace App\Services;

use App\Enums\BagStatus;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Incident;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\User;
use App\Support\DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Vòng đời chuyến xe: xuất bến, đến nơi, sự cố dọc đường.
 */
class TripService
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function depart(Trip $trip, User $driver): Trip
    {
        return DB::transaction(function () use ($trip, $driver) {
            $trip = $this->lockOwnTrip($trip, $driver);

            if ($trip->status !== TripStatus::Scheduled) {
                throw new DomainException('Chuyến xe đã xuất bến.');
            }
            if (! $trip->bags()->exists()) {
                throw new DomainException('Chưa có túi hàng nào được bàn giao lên xe.');
            }

            $trip->update(['status' => TripStatus::InTransit, 'departed_at' => now()]);
            $trip->bags()->update(['status' => BagStatus::InTransit]);

            foreach ($this->shipmentsOnTrip($trip) as $shipment) {
                $shipment->update(['status' => ShipmentStatus::InTransit, 'current_office_id' => null]);
                $this->shipments->log($shipment, 'Rời '.$trip->from->name.', đang chuyển đến '.$trip->to->name, $driver, $trip->from_office_id);
            }

            return $trip;
        });
    }

    public function arrive(Trip $trip, User $driver): Trip
    {
        return DB::transaction(function () use ($trip, $driver) {
            $trip = $this->lockOwnTrip($trip, $driver);

            if ($trip->status !== TripStatus::InTransit) {
                throw new DomainException('Chuyến xe chưa xuất bến hoặc đã đến nơi.');
            }

            $trip->update(['status' => TripStatus::Arrived, 'arrived_at' => now()]);
            $trip->bags()->update(['status' => BagStatus::Arrived]);

            return $trip;
        });
    }

    /** Báo sự cố: ghi nhận và lùi thời gian giao dự kiến của mọi bưu gửi trên xe. */
    public function reportIncident(Trip $trip, User $driver, string $type, int $delayMinutes, string $description): Incident
    {
        if (! isset(Incident::TYPES[$type])) {
            throw new DomainException('Loại sự cố không hợp lệ.');
        }

        return DB::transaction(function () use ($trip, $driver, $type, $delayMinutes, $description) {
            $trip = $this->lockOwnTrip($trip, $driver);

            if ($trip->status === TripStatus::Arrived) {
                throw new DomainException('Chuyến xe đã kết thúc.');
            }

            $incident = $trip->incidents()->create([
                'driver_id' => $driver->id,
                'type' => $type,
                'delay_minutes' => $delayMinutes,
                'description' => $description,
            ]);

            foreach ($this->shipmentsOnTrip($trip) as $shipment) {
                if ($delayMinutes > 0) {
                    $shipment->update(['predicted_delivery_at' => $shipment->predicted_delivery_at->addMinutes($delayMinutes)]);
                }
                $this->shipments->log(
                    $shipment,
                    'Chuyến xe gặp sự cố ('.mb_strtolower(Incident::TYPES[$type]).')'.($delayMinutes > 0 ? ", dự kiến trễ {$delayMinutes} phút" : ''),
                    $driver,
                );
            }

            return $incident;
        });
    }

    /** @return Collection<int, Shipment> */
    private function shipmentsOnTrip(Trip $trip)
    {
        return Shipment::query()
            ->whereHas('bags', fn ($q) => $q->where('trip_id', $trip->id))
            ->lockForUpdate()
            ->get();
    }

    private function lockOwnTrip(Trip $trip, User $driver): Trip
    {
        $locked = Trip::whereKey($trip->id)->lockForUpdate()->firstOrFail();

        if ($locked->driver_id !== $driver->id) {
            throw new DomainException('Chuyến xe này không được giao cho bạn.');
        }

        return $locked;
    }
}
