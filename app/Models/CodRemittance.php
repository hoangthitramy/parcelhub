<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodRemittance extends Model
{
    protected $guarded = ['id'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function postman(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postman_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
