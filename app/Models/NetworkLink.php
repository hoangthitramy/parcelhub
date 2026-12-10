<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetworkLink extends Model
{
    protected $fillable = ['from_office_id', 'to_office_id', 'distance_km', 'transit_hours', 'is_active'];

    protected function casts(): array
    {
        return ['transit_hours' => 'float', 'is_active' => 'boolean'];
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'from_office_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'to_office_id');
    }
}
