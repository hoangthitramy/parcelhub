<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\User;
use App\Support\DomainException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Tạo, sửa, hủy bưu gửi. Lúc tạo và lúc sửa luôn tính lại cước và tuyến.
 */
class ShipmentService
{
    public function __construct(
        private readonly FeeCalculator $fees,
        private readonly RoutePlanner $planner,
    ) {}

    /**
     * Báo giá trước khi tạo: dùng cho trang tra cước công khai và API.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function quote(array $input, bool $atCounter = false): array
    {
        $origin = Office::findOrFail($input['origin_office_id']);
        $destination = Office::findOrFail($input['destination_office_id']);
        $service = ServiceType::from($input['service']);

        $fee = $this->fees->calculate(
            $origin,
            $destination,
            (int) $input['weight_grams'],
            (int) ($input['length_cm'] ?? 0),
            (int) ($input['width_cm'] ?? 0),
            (int) ($input['height_cm'] ?? 0),
            $service,
            (int) ($input['cod_amount'] ?? 0),
            (int) ($input['declared_value'] ?? 0),
        );

        $plan = $this->planner->plan($origin->id, $destination->id, $service, includePickup: ! $atCounter);

        return $fee + [
            'route' => $plan['route'],
            'transit_hours' => $plan['transit_hours'],
            'total_hours' => $plan['total_hours'],
            'predicted_at' => $plan['predicted_at'],
        ];
    }

    /** @param  array<string, mixed>  $input */
    public function create(array $input, User $actor): Shipment
    {
        $atCounter = $actor->role === Role::Receptionist;

        if ($atCounter && (int) $input['origin_office_id'] !== $actor->office_id) {
            throw new DomainException('Nhân viên chỉ nhận hàng tại bưu cục của mình.');
        }

        $quote = $this->quote($input, $atCounter);

        return DB::transaction(function () use ($input, $actor, $atCounter, $quote) {
            $shipment = Shipment::create([
                ...$this->shipmentAttributes($input, $quote),
                'code' => $this->generateCode(),
                'customer_id' => $actor->role === Role::Customer ? $actor->id : null,
                'created_by' => $actor->id,
                'status' => $atCounter ? ShipmentStatus::AtOffice : ShipmentStatus::Created,
                'current_office_id' => $atCounter ? $input['origin_office_id'] : null,
            ]);

            $this->log(
                $shipment,
                $atCounter
                    ? 'Bưu cục '.$shipment->origin->name.' nhận hàng tại quầy'
                    : 'Đơn hàng được tạo, chờ bưu tá đến lấy hàng',
                $actor,
                $atCounter ? $shipment->origin_office_id : null,
            );

            return $shipment;
        });
    }

    /** @param  array<string, mixed>  $input */
    public function update(Shipment $shipment, array $input, User $actor): Shipment
    {
        $this->ensureCanModify($shipment, $actor);

        // Bưu gửi nhận tại quầy đã ở bưu cục gốc, không thể đổi bưu cục gốc.
        if ($shipment->status === ShipmentStatus::AtOffice) {
            $input['origin_office_id'] = $shipment->origin_office_id;
        }

        $quote = $this->quote($input, atCounter: $shipment->status === ShipmentStatus::AtOffice);

        return DB::transaction(function () use ($shipment, $input, $actor, $quote) {
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $this->ensureCanModify($locked, $actor);

            $locked->update($this->shipmentAttributes($input, $quote));
            $this->log($locked, 'Thông tin đơn hàng được cập nhật, cước mới '.number_format($quote['total_fee'], 0, ',', '.').' đ', $actor);

            return $locked;
        });
    }

    public function cancel(Shipment $shipment, User $actor, ?string $reason = null): Shipment
    {
        return DB::transaction(function () use ($shipment, $actor, $reason) {
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $this->ensureCanModify($locked, $actor);

            $locked->update([
                'status' => ShipmentStatus::Cancelled,
                'cancelled_at' => now(),
                'current_office_id' => null,
            ]);
            $locked->tasks()->open()->update(['completed_at' => now(), 'result' => 'cancelled']);

            $this->log($locked, 'Đơn hàng đã bị hủy'.($reason ? ': '.$reason : ''), $actor);

            return $locked;
        });
    }

    public function canModify(Shipment $shipment, User $actor): bool
    {
        if ($shipment->is_return) {
            return false;
        }

        $statusAllows = $shipment->status === ShipmentStatus::Created
            || ($shipment->status === ShipmentStatus::AtOffice
                && $shipment->current_office_id === $shipment->origin_office_id
                && ! $shipment->bags()->exists());

        if (! $statusAllows) {
            return false;
        }

        return match ($actor->role) {
            Role::Customer => $shipment->customer_id === $actor->id,
            Role::Receptionist => $shipment->origin_office_id === $actor->office_id,
            Role::Admin => true,
            default => false,
        };
    }

    public function log(Shipment $shipment, string $description, ?User $actor = null, ?int $officeId = null): void
    {
        $shipment->events()->create([
            'status' => $shipment->status,
            'office_id' => $officeId,
            'user_id' => $actor?->id,
            'description' => $description,
            'occurred_at' => now(),
        ]);
    }

    private function ensureCanModify(Shipment $shipment, User $actor): void
    {
        if (! $this->canModify($shipment, $actor)) {
            throw new DomainException('Bưu gửi đã được xử lý, không thể hủy hoặc sửa nữa.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    private function shipmentAttributes(array $input, array $quote): array
    {
        return [
            'sender_name' => $input['sender_name'],
            'sender_phone' => $input['sender_phone'],
            'sender_address' => $input['sender_address'],
            'receiver_name' => $input['receiver_name'],
            'receiver_phone' => $input['receiver_phone'],
            'receiver_address' => $input['receiver_address'],
            'origin_office_id' => $input['origin_office_id'],
            'destination_office_id' => $input['destination_office_id'],
            'weight_grams' => $input['weight_grams'],
            'length_cm' => $input['length_cm'] ?? 0,
            'width_cm' => $input['width_cm'] ?? 0,
            'height_cm' => $input['height_cm'] ?? 0,
            'service' => $input['service'],
            'content' => $input['content'] ?? null,
            'cod_amount' => $input['cod_amount'] ?? 0,
            'declared_value' => $input['declared_value'] ?? 0,
            'note' => $input['note'] ?? null,
            'chargeable_weight_grams' => $quote['chargeable_weight_grams'],
            'shipping_fee' => $quote['shipping_fee'],
            'cod_fee' => $quote['cod_fee'],
            'insurance_fee' => $quote['insurance_fee'],
            'total_fee' => $quote['total_fee'],
            'planned_route' => $quote['route'],
            'predicted_delivery_at' => $quote['predicted_at'],
        ];
    }

    private function generateCode(): string
    {
        do {
            $code = 'PH'.CarbonImmutable::now()->format('ymd').random_int(10000, 99999);
        } while (Shipment::where('code', $code)->exists());

        return $code;
    }
}
