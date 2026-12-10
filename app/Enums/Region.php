<?php

namespace App\Enums;

enum Region: string
{
    case North = 'north';
    case Central = 'central';
    case South = 'south';

    public function label(): string
    {
        return match ($this) {
            self::North => 'Miền Bắc',
            self::Central => 'Miền Trung',
            self::South => 'Miền Nam',
        };
    }
}
