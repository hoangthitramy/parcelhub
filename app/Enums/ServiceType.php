<?php

namespace App\Enums;

enum ServiceType: string
{
    case Standard = 'standard';
    case Express = 'express';

    public function label(): string
    {
        return $this === self::Express ? 'Chuyển phát nhanh' : 'Chuyển phát tiêu chuẩn';
    }
}
