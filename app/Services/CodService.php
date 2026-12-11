<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\CodRemittance;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\User;
use App\Support\DomainException;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Đối soát tiền thu hộ: bưu tá thu tiền của người nhận khi phát,
 * cuối ca nộp về bưu cục, nhân viên bưu cục đếm tiền và xác nhận.
 */
class CodService
{
    /**
     * Bưu tá của một bưu cục cùng số tiền đang giữ.
     *
     * @return Collection<int, array{postman: User, amount: int, count: int, oldest: ?Carbon}>
     */
    public function outstanding(Office $office): Collection
    {
        $held = Shipment::codHeld()
            ->whereIn('cod_collected_by', User::where('office_id', $office->id)->where('role', Role::Postman)->pluck('id'))
            ->get(['id', 'cod_amount', 'cod_collected_by', 'cod_collected_at'])
            ->groupBy('cod_collected_by');

        return User::where('office_id', $office->id)->where('role', Role::Postman)->orderBy('name')->get()
            ->map(fn (User $postman) => [
                'postman' => $postman,
                'amount' => (int) ($held[$postman->id] ?? collect())->sum('cod_amount'),
                'count' => ($held[$postman->id] ?? collect())->count(),
                'oldest' => ($held[$postman->id] ?? collect())->min('cod_collected_at'),
            ]);
    }

    /**
     * Nhân viên bưu cục xác nhận đã nhận tiền của bưu tá.
     * Số tiền đếm được phải khớp đúng tổng các đơn bưu tá đang giữ.
     */
    public function remit(User $postman, User $staff, int $countedAmount, ?string $note = null): CodRemittance
    {
        if ($postman->role !== Role::Postman) {
            throw new DomainException('Chỉ bưu tá mới nộp tiền thu hộ.');
        }
        if ($staff->role !== Role::Admin && ($staff->role !== Role::HubStaff || $staff->office_id !== $postman->office_id)) {
            throw new DomainException('Bạn không phụ trách bưu cục của bưu tá này.');
        }

        return DB::transaction(function () use ($postman, $staff, $countedAmount, $note) {
            $shipments = Shipment::codHeld()->where('cod_collected_by', $postman->id)->lockForUpdate()->get();
            $expected = (int) $shipments->sum('cod_amount');

            if ($shipments->isEmpty()) {
                throw new DomainException('Bưu tá không giữ khoản thu hộ nào.');
            }
            if ($countedAmount !== $expected) {
                $diff = $countedAmount - $expected;
                throw new DomainException(sprintf(
                    'Số tiền nộp %s so với sổ (%s): %s. Kiểm tra lại trước khi xác nhận.',
                    $diff > 0 ? 'thừa' : 'thiếu',
                    Money::vnd($expected),
                    Money::vnd(abs($diff)),
                ));
            }

            $remittance = CodRemittance::create([
                'code' => 'NT'.now()->format('ymd').strtoupper(Str::random(4)),
                'postman_id' => $postman->id,
                'office_id' => $postman->office_id,
                'received_by' => $staff->id,
                'amount' => $expected,
                'shipments_count' => $shipments->count(),
                'note' => $note,
            ]);

            Shipment::whereKey($shipments->modelKeys())->update(['cod_remittance_id' => $remittance->id]);

            return $remittance;
        });
    }

    /** Tổng tiền đang nằm trong tay bưu tá toàn mạng lưới. */
    public function totalHeld(): int
    {
        return (int) Shipment::codHeld()->sum('cod_amount');
    }
}
