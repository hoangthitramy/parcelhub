<?php

namespace App\Enums;

enum Role: string
{
    case Customer = 'customer';
    case Receptionist = 'receptionist';
    case Postman = 'postman';
    case HubStaff = 'hub_staff';
    case Driver = 'driver';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Khách hàng',
            self::Receptionist => 'Nhân viên tiếp nhận',
            self::Postman => 'Bưu tá',
            self::HubStaff => 'Nhân viên bưu cục',
            self::Driver => 'Tài xế',
            self::Admin => 'Quản trị viên',
        };
    }

    /** Vai trò làm việc tại một bưu cục cụ thể. */
    public function needsOffice(): bool
    {
        return in_array($this, [self::Receptionist, self::Postman, self::HubStaff], true);
    }
}
