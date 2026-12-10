<?php

namespace App\Services;

use App\Enums\ServiceType;
use App\Models\NetworkLink;
use App\Models\Office;
use App\Support\DomainException;
use Carbon\CarbonImmutable;
use SplPriorityQueue;

/**
 * Tìm tuyến nhanh nhất giữa hai bưu cục và ước lượng giờ giao.
 *
 * Tìm đường đi ngắn nhất (theo giờ) trên mạng lưới bưu cục bằng Dijkstra,
 * rồi cộng thời gian thu gom, khai thác tại mỗi điểm trung chuyển và phát chặng cuối
 * để ra thời điểm giao dự kiến.
 */
class RoutePlanner
{
    /** Giờ chờ khai thác + chờ chuyến tại mỗi điểm trung chuyển. */
    public const HANDLING_HOURS = ['standard' => 6, 'express' => 3];

    /** Giờ từ lúc tạo đơn đến khi hàng về bưu cục gốc. */
    public const PICKUP_HOURS = ['standard' => 6, 'express' => 3];

    /** Giờ phát chặng cuối. */
    public const LAST_MILE_HOURS = ['standard' => 8, 'express' => 4];

    /**
     * @return array{route:list<int>, transit_hours:float, total_hours:float, predicted_at:CarbonImmutable}
     */
    public function plan(
        int $fromOfficeId,
        int $toOfficeId,
        ServiceType $service,
        ?CarbonImmutable $startAt = null,
        bool $includePickup = true,
    ): array {
        $route = $this->shortestPath($fromOfficeId, $toOfficeId);
        $transit = $this->transitHours($route);

        $hours = $transit
            + max(0, count($route) - 2) * self::HANDLING_HOURS[$service->value]
            + self::LAST_MILE_HOURS[$service->value]
            + ($includePickup ? self::PICKUP_HOURS[$service->value] : 0);

        $start = $startAt ?? CarbonImmutable::now();

        return [
            'route' => $route,
            'transit_hours' => $transit,
            'total_hours' => $hours,
            'predicted_at' => $start->addMinutes((int) round($hours * 60)),
        ];
    }

    /**
     * Dijkstra trên đồ thị có hướng, trọng số là giờ vận chuyển.
     *
     * @return list<int> Danh sách id bưu cục, từ điểm đi đến điểm đến.
     */
    public function shortestPath(int $from, int $to): array
    {
        if ($from === $to) {
            return [$from];
        }

        $graph = $this->graph();
        $dist = [$from => 0.0];
        $prev = [];
        $queue = new SplPriorityQueue;
        $queue->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        $queue->insert($from, 0);

        while (! $queue->isEmpty()) {
            ['data' => $node, 'priority' => $priority] = $queue->extract();
            $cost = -$priority;

            if ($cost > ($dist[$node] ?? INF)) {
                continue; // bản ghi cũ trong hàng đợi
            }
            if ($node === $to) {
                break;
            }

            foreach ($graph[$node] ?? [] as $next => $hours) {
                $candidate = $cost + $hours;
                if ($candidate < ($dist[$next] ?? INF)) {
                    $dist[$next] = $candidate;
                    $prev[$next] = $node;
                    $queue->insert($next, -$candidate);
                }
            }
        }

        if (! isset($dist[$to])) {
            throw new DomainException('Chưa có tuyến vận chuyển giữa hai bưu cục này.');
        }

        $path = [$to];
        while (end($path) !== $from) {
            $path[] = $prev[end($path)];
        }

        return array_reverse($path);
    }

    /** @param  list<int>  $route */
    public function transitHours(array $route): float
    {
        $graph = $this->graph();
        $total = 0.0;

        for ($i = 0; $i < count($route) - 1; $i++) {
            $total += $graph[$route[$i]][$route[$i + 1]] ?? 0;
        }

        return $total;
    }

    /** @var array<int, array<int, float>>|null */
    private ?array $graph = null;

    /** Bỏ bộ nhớ đệm khi mạng lưới vừa thay đổi. */
    public function refresh(): void
    {
        $this->graph = null;
    }

    /** @return array<int, array<int, float>> */
    private function graph(): array
    {
        if ($this->graph !== null) {
            return $this->graph;
        }

        $activeOffices = Office::query()->where('is_active', true)->pluck('id')->flip();
        $graph = [];

        NetworkLink::query()->where('is_active', true)->get()
            ->each(function (NetworkLink $link) use (&$graph, $activeOffices) {
                if (isset($activeOffices[$link->from_office_id], $activeOffices[$link->to_office_id])) {
                    $graph[$link->from_office_id][$link->to_office_id] = (float) $link->transit_hours;
                }
            });

        return $this->graph = $graph;
    }
}
