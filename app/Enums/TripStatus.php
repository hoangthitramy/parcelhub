<?php

namespace App\Enums;

enum TripStatus: string
{
    case Scheduled = 'scheduled';
    case InTransit = 'in_transit';
    case Arrived = 'arrived';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Chờ xuất bến',
            self::InTransit => 'Đang chạy',
            self::Arrived => 'Đã đến',
        };
    }
}
