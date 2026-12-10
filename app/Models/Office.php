<?php

namespace App\Models;

use App\Enums\Region;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Office extends Model
{
    protected $fillable = ['code', 'name', 'type', 'province', 'region', 'address', 'is_active'];

    protected function casts(): array
    {
        return ['region' => Region::class, 'is_active' => 'boolean'];
    }

    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(NetworkLink::class, 'from_office_id');
    }

    public function originShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_office_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isHub(): bool
    {
        return $this->type === 'hub';
    }

    public function typeLabel(): string
    {
        return $this->isHub() ? 'Trung tâm khai thác' : 'Bưu cục';
    }
}
