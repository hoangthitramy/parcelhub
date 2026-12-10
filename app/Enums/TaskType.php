<?php

namespace App\Enums;

enum TaskType: string
{
    case Pickup = 'pickup';
    case Delivery = 'delivery';

    public function label(): string
    {
        return $this === self::Pickup ? 'Thu gom' : 'Phát hàng';
    }
}
