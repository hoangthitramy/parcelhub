<?php

namespace App\Http\Resources;

use App\Models\Shipment;
use App\Models\ShipmentEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Shipment */
class ShipmentResource extends JsonResource
{
    public function __construct($resource, private readonly bool $public = false)
    {
        parent::__construct($resource);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $office = fn ($o) => $o ? ['id' => $o->id, 'code' => $o->code, 'name' => $o->name] : null;

        $data = [
            'code' => $this->code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'service' => $this->service->value,
            'is_return' => $this->is_return,
            'origin' => $office($this->origin),
            'destination' => $office($this->destination),
            'current_office' => $this->whenLoaded('currentOffice', fn () => $office($this->currentOffice)),
            'predicted_delivery_at' => $this->predicted_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn (ShipmentEvent $e) => [
                'status' => $e->status->value,
                'description' => $e->description,
                'office' => $e->office?->name,
                'occurred_at' => $e->occurred_at->toIso8601String(),
            ])),
        ];

        if ($this->public) {
            return $data; // tra cứu công khai: không lộ thông tin cá nhân và cước
        }

        return $data + [
            'sender' => ['name' => $this->sender_name, 'phone' => $this->sender_phone, 'address' => $this->sender_address],
            'receiver' => ['name' => $this->receiver_name, 'phone' => $this->receiver_phone, 'address' => $this->receiver_address],
            'weight_grams' => $this->weight_grams,
            'chargeable_weight_grams' => $this->chargeable_weight_grams,
            'cod_amount' => $this->cod_amount,
            'fee' => [
                'shipping' => $this->shipping_fee,
                'cod' => $this->cod_fee,
                'insurance' => $this->insurance_fee,
                'total' => $this->total_fee,
            ],
            'planned_route' => $this->planned_route,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
