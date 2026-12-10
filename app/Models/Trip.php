<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Trip extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'scheduled_at' => 'datetime',
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'from_office_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(Office::class, 'to_office_id');
    }

    public function bags(): HasMany
    {
        return $this->hasMany(Bag::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->latest();
    }

    /** Giờ đến dự kiến: giờ xuất bến (hoặc giờ lịch) + giờ chạy của tuyến + thời gian trễ đã báo. */
    public function expectedArrival(): ?Carbon
    {
        $hours = NetworkLink::where('from_office_id', $this->from_office_id)
            ->where('to_office_id', $this->to_office_id)->value('transit_hours');

        if ($hours === null) {
            return null;
        }

        return ($this->departed_at ?? $this->scheduled_at)->copy()
            ->addMinutes((int) round($hours * 60) + (int) $this->incidents->sum('delay_minutes'));
    }
}
