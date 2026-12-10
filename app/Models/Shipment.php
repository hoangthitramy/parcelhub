<?php

namespace App\Models;

use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'service' => ServiceType::class,
            'planned_route' => 'array',
            'predicted_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_return' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'destination_office_id');
    }

    public function currentOffice(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'current_office_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function bags(): BelongsToMany
    {
        return $this->belongsToMany(Bag::class);
    }

    /** Có thể hủy / sửa khi hàng chưa rời tay người gửi. */
    public function isEditable(): bool
    {
        return $this->status === ShipmentStatus::Created;
    }

    /**
     * Bưu cục kế tiếp trên tuyến dự kiến, tính từ bưu cục hiện tại.
     * Trả về null khi hàng đã ở bưu cục đích.
     */
    public function nextHopId(): ?int
    {
        $route = array_map('intval', $this->planned_route ?? []);
        $index = array_search((int) $this->current_office_id, $route, true);

        if ($index === false || $index === count($route) - 1) {
            return null;
        }

        return $route[$index + 1];
    }

    public function isAtDestination(): bool
    {
        return $this->current_office_id === $this->destination_office_id;
    }

    public function chargeableWeightKg(): string
    {
        return number_format($this->chargeable_weight_grams / 1000, 2, ',', '.');
    }
}
