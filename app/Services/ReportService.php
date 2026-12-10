<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Incident;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\Task;
use Carbon\CarbonImmutable;

/**
 * Số liệu cho trang tổng quan: sản lượng, doanh thu, tỷ lệ đúng hẹn, phát lỗi và sự cố.
 */
class ReportService
{
    /** @return array<string, mixed> */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $inRange = fn () => Shipment::query()->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()]);

        $byStatus = $inRange()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $billable = $inRange()->where('status', '!=', ShipmentStatus::Cancelled->value);

        $delivered = Shipment::query()
            ->whereIn('status', [ShipmentStatus::Delivered->value, ShipmentStatus::Returned->value])
            ->whereBetween('delivered_at', [$from->startOfDay(), $to->endOfDay()]);

        $deliveredCount = (clone $delivered)->count();
        $onTime = (clone $delivered)->whereColumn('delivered_at', '<=', 'predicted_delivery_at')->count();

        $deliveryTasks = Task::query()
            ->where('type', 'delivery')
            ->whereIn('result', ['done', 'failed'])
            ->whereBetween('completed_at', [$from->startOfDay(), $to->endOfDay()]);

        $attempts = (clone $deliveryTasks)->count();
        $firstTimeSuccess = (clone $deliveryTasks)->where('result', 'done')->count();

        return [
            'total' => (int) $byStatus->sum(),
            'by_status' => collect(ShipmentStatus::cases())
                ->mapWithKeys(fn (ShipmentStatus $s) => [$s->label() => (int) ($byStatus[$s->value] ?? 0)])
                ->filter(),
            'revenue' => (int) (clone $billable)->sum('total_fee'),
            'cod_total' => (int) (clone $billable)->sum('cod_amount'),
            'delivered' => $deliveredCount,
            'on_time_rate' => $deliveredCount ? round($onTime / $deliveredCount * 100, 1) : null,
            'delivery_success_rate' => $attempts ? round($firstTimeSuccess / $attempts * 100, 1) : null,
            'daily' => $this->daily($from, $to),
            'failure_reasons' => Task::query()
                ->where('result', 'failed')
                ->whereBetween('completed_at', [$from->startOfDay(), $to->endOfDay()])
                ->selectRaw('failure_reason, count(*) as total')
                ->groupBy('failure_reason')
                ->orderByDesc('total')
                ->limit(5)
                ->pluck('total', 'failure_reason'),
            'incidents' => Incident::query()
                ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
                ->selectRaw('type, count(*) as total, sum(delay_minutes) as delay')
                ->groupBy('type')
                ->get()
                ->map(fn ($row) => [
                    'label' => Incident::TYPES[$row->type] ?? $row->type,
                    'total' => (int) $row->total,
                    'delay' => (int) $row->delay,
                ]),
            'top_offices' => Office::query()
                ->withCount(['originShipments as volume' => fn ($q) => $q->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])])
                ->orderByDesc('volume')
                ->limit(5)
                ->get(['id', 'name'])
                ->filter(fn (Office $office) => $office->volume > 0)
                ->values(),
        ];
    }

    /** @return list<array{date:string, count:int, revenue:int}> */
    private function daily(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = Shipment::query()
            ->where('status', '!=', ShipmentStatus::Cancelled->value)
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->get(['created_at', 'total_fee'])
            ->groupBy(fn (Shipment $s) => $s->created_at->toDateString());

        $days = [];
        for ($day = $from->startOfDay(); $day <= $to; $day = $day->addDay()) {
            $group = $rows->get($day->toDateString(), collect());
            $days[] = [
                'date' => $day->format('d/m'),
                'count' => $group->count(),
                'revenue' => (int) $group->sum('total_fee'),
            ];
        }

        return $days;
    }
}
