<?php

namespace App\Enums;

enum BagStatus: string
{
    case Open = 'open';
    case Sealed = 'sealed';
    case HandedOver = 'handed_over';
    case InTransit = 'in_transit';
    case Arrived = 'arrived';
    case Received = 'received';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Đang đóng',
            self::Sealed => 'Đã niêm phong',
            self::HandedOver => 'Đã bàn giao xe',
            self::InTransit => 'Đang vận chuyển',
            self::Arrived => 'Đã đến, chờ nhập',
            self::Received => 'Đã nhập',
        };
    }
}
