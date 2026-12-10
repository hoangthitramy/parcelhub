<?php

namespace App\Models;

use App\Enums\BagStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bag extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['status' => BagStatus::class, 'sealed_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(Shipment::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'origin_office_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'destination_office_id');
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
