<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    public const TYPES = [
        'breakdown' => 'Hỏng xe',
        'traffic' => 'Tắc đường',
        'accident' => 'Tai nạn',
        'weather' => 'Thời tiết',
        'other' => 'Khác',
    ];

    protected $guarded = ['id'];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
