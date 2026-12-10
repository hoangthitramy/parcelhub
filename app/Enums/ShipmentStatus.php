<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case Created = 'created';                 // Đã tạo, chờ thu gom
    case PickedUp = 'picked_up';              // Bưu tá đã lấy hàng, đang mang về bưu cục
    case AtOffice = 'at_office';              // Đang nằm tại một bưu cục
    case InBag = 'in_bag';                    // Đã đóng túi, chờ lên xe
    case InTransit = 'in_transit';            // Đang trên xe tải giữa hai bưu cục
    case OutForDelivery = 'out_for_delivery'; // Bưu tá đang đi phát
    case Delivered = 'delivered';
    case Returned = 'returned';               // Đã hoàn về người gửi
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Chờ thu gom',
            self::PickedUp => 'Đã lấy hàng',
            self::AtOffice => 'Tại bưu cục',
            self::InBag => 'Đã đóng túi',
            self::InTransit => 'Đang vận chuyển',
            self::OutForDelivery => 'Đang phát',
            self::Delivered => 'Đã phát',
            self::Returned => 'Đã hoàn',
            self::Cancelled => 'Đã hủy',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Created => 'warning',
            self::AtOffice, self::InBag => 'violet',
            self::PickedUp, self::InTransit, self::OutForDelivery => 'info',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
            self::Returned => 'muted',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Created => 'clipboard',
            self::PickedUp => 'bike',
            self::AtOffice => 'warehouse',
            self::InBag => 'bag',
            self::InTransit => 'truck',
            self::OutForDelivery => 'bike',
            self::Delivered => 'package-check',
            self::Returned => 'undo',
            self::Cancelled => 'x',
        };
    }

    /** Bước tương ứng trên thanh tiến trình 5 bước của trang chi tiết. */
    public function step(): int
    {
        return match ($this) {
            self::Created, self::Cancelled => 0,
            self::PickedUp => 1,
            self::AtOffice, self::InBag, self::InTransit => 2,
            self::OutForDelivery => 3,
            self::Delivered, self::Returned => 4,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned, self::Cancelled], true);
    }
}
