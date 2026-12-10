<?php

namespace App\Models;

use App\Enums\TaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['type' => TaskType::class, 'completed_at' => 'datetime'];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function postman(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postman_id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('completed_at');
    }
}
