<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\Task;
use App\Models\Trip;
use App\Models\User;
use App\Support\Money;

/**
 * Việc còn dở dang gắn với một nhân viên hoặc một bưu cục.
 * Dùng để chặn khóa tài khoản / tạm ngưng bưu cục khi việc chưa được bàn giao xong.
 */
class PendingWork
{
    private const FINISHED = [ShipmentStatus::Delivered, ShipmentStatus::Returned, ShipmentStatus::Cancelled];

    /** @return list<string> Mỗi dòng là một lý do; rỗng nghĩa là không còn gì dở. */
    public function ofUser(User $user): array
    {
        $reasons = [];

        $tasks = Task::open()->where('postman_id', $user->id)->count();
        if ($tasks > 0) {
            $reasons[] = "còn {$tasks} việc thu gom / phát chưa xong";
        }

        $cod = (int) Shipment::codHeld()->where('cod_collected_by', $user->id)->sum('cod_amount');
        if ($cod > 0) {
            $reasons[] = 'còn giữ '.Money::vnd($cod).' tiền thu hộ chưa nộp';
        }

        $trips = Trip::where('driver_id', $user->id)->whereIn('status', [TripStatus::Scheduled, TripStatus::InTransit])->count();
        if ($trips > 0) {
            $reasons[] = "còn {$trips} chuyến xe chưa kết thúc";
        }

        return $reasons;
    }

    /** @return list<string> */
    public function atOffice(Office $office): array
    {
        $reasons = [];
        $unfinished = Shipment::whereNotIn('status', self::FINISHED);

        $here = (clone $unfinished)->where('current_office_id', $office->id)->count();
        if ($here > 0) {
            $reasons[] = "{$here} bưu gửi đang nằm tại bưu cục";
        }

        $incoming = (clone $unfinished)->where('destination_office_id', $office->id)->where(
            fn ($q) => $q->whereNull('current_office_id')->orWhere('current_office_id', '!=', $office->id)
        )->count();
        if ($incoming > 0) {
            $reasons[] = "{$incoming} bưu gửi đang trên đường tới để phát";
        }

        $trips = Trip::whereIn('status', [TripStatus::Scheduled, TripStatus::InTransit])
            ->where(fn ($q) => $q->where('from_office_id', $office->id)->orWhere('to_office_id', $office->id))
            ->count();
        if ($trips > 0) {
            $reasons[] = "{$trips} chuyến xe chưa kết thúc đi / đến bưu cục";
        }

        return $reasons;
    }
}
