<?php

namespace App\Support;

use App\Models\NetworkLink;
use App\Models\Office;
use Illuminate\Support\Collection;

/**
 * Tính tọa độ để vẽ sơ đồ mạng lưới lên SVG.
 * Mỗi tỉnh lấy theo kinh độ / vĩ độ gần đúng; các bưu cục cùng tỉnh xếp vòng quanh điểm của tỉnh.
 */
class NetworkMap
{
    public const WIDTH = 420;

    public const HEIGHT = 560;

    /** [vĩ độ, kinh độ] gần đúng của trung tâm tỉnh / thành. */
    private const PROVINCES = [
        'Hà Nội' => [21.03, 105.85], 'Hải Phòng' => [20.86, 106.68], 'Quảng Ninh' => [21.0, 107.3],
        'Bắc Ninh' => [21.18, 106.07], 'Nam Định' => [20.43, 106.17], 'Thái Nguyên' => [21.59, 105.85],
        'Lào Cai' => [22.48, 103.97], 'Thanh Hóa' => [19.8, 105.78], 'Nghệ An' => [18.67, 105.68],
        'Hà Tĩnh' => [18.34, 105.9], 'Quảng Bình' => [17.47, 106.6], 'Huế' => [16.46, 107.6],
        'Đà Nẵng' => [16.05, 108.2], 'Quảng Nam' => [15.57, 108.47], 'Quảng Ngãi' => [15.12, 108.8],
        'Bình Định' => [13.78, 109.22], 'Khánh Hòa' => [12.24, 109.19], 'Đắk Lắk' => [12.67, 108.04],
        'Lâm Đồng' => [11.94, 108.44], 'Đồng Nai' => [10.95, 106.82], 'Bình Dương' => [11.0, 106.65],
        'TP. Hồ Chí Minh' => [10.78, 106.7], 'Bà Rịa - Vũng Tàu' => [10.35, 107.08], 'Long An' => [10.54, 106.41],
        'Cần Thơ' => [10.03, 105.78], 'An Giang' => [10.38, 105.43], 'Kiên Giang' => [10.01, 105.08],
        'Cà Mau' => [9.18, 105.15],
    ];

    private const REGION_FALLBACK = [
        'north' => [21.0, 105.8], 'central' => [16.0, 108.0], 'south' => [10.8, 106.6],
    ];

    /** Khung vĩ độ / kinh độ của sơ đồ (bao trọn lãnh thổ đất liền). */
    private const LAT = [9.3, 22.2];

    private const LON = [103.8, 110.0];

    /**
     * @param  Collection<int, Office>  $offices
     * @param  Collection<int, NetworkLink>  $links
     * @return array{nodes: Collection, edges: Collection}
     */
    public static function build(Collection $offices, Collection $links): array
    {
        $groups = $offices->groupBy('province');
        $centers = $groups->map(fn (Collection $group, string $province) => self::project(
            self::PROVINCES[$province] ?? self::REGION_FALLBACK[$group->first()->region->value]
        ));
        $placed = $centers->values()->all();

        $nodes = $groups->flatMap(function (Collection $group, string $province) use ($centers, &$placed) {
            [$cx, $cy] = $centers[$province];
            $hasHub = $group->contains->isHub();

            return $group->map(function (Office $office) use ($cx, $cy, $hasHub, $group, &$placed) {
                if ($office->isHub() || (! $hasHub && $group->count() === 1)) {
                    return ['office' => $office, 'x' => $cx, 'y' => $cy, 'anchor' => 'auto'];
                }
                // Bưu cục cùng tỉnh xếp quanh điểm của tỉnh, chọn hướng xa các điểm đã vẽ nhất để nhãn không chồng nhau.
                $best = null;
                foreach ([210, 180, 150, 240, 120, 90] as $deg) {
                    $x = round($cx + cos(deg2rad($deg)) * 34, 1);
                    $y = round($cy + sin(deg2rad($deg)) * 34, 1);
                    $gap = min(array_map(fn ($p) => hypot($p[0] - $x, ($p[1] - $y) * 1.6), $placed));
                    if ($best === null || $gap > $best[2] + 4) {
                        $best = [$x, $y, $gap];
                    }
                }
                $placed[] = [$best[0], $best[1]];

                return ['office' => $office, 'x' => $best[0], 'y' => $best[1], 'anchor' => $best[0] < $cx - 5 ? 'end' : 'start'];
            });
        })->keyBy(fn ($n) => $n['office']->id);

        // Bưu cục đứng riêng: nhãn đặt về phía xa trung tâm khai thác gần nhất.
        $hubs = $nodes->filter(fn ($n) => $n['office']->isHub());
        $nodes = $nodes->map(function ($n) use ($hubs) {
            if ($n['anchor'] === 'auto') {
                $hub = $hubs->sortBy(fn ($h) => hypot($h['x'] - $n['x'], $h['y'] - $n['y']))->first();
                $n['anchor'] = $n['office']->isHub() || ! $hub || $n['x'] >= $hub['x'] ? 'start' : 'end';
            }

            return $n;
        });

        $edges = $links->groupBy(fn (NetworkLink $l) => min($l->from_office_id, $l->to_office_id).'-'.max($l->from_office_id, $l->to_office_id))
            ->map(function (Collection $pair) use ($nodes) {
                $link = $pair->first();
                $a = $nodes[$link->from_office_id] ?? null;
                $b = $nodes[$link->to_office_id] ?? null;
                if (! $a || ! $b) {
                    return null;
                }

                return [
                    'a' => $a, 'b' => $b,
                    'hours' => $link->transit_hours,
                    'trunk' => $a['office']->isHub() && $b['office']->isHub(),
                    'active' => $pair->every->is_active,
                ];
            })->filter()->values();

        return ['nodes' => $nodes, 'edges' => $edges];
    }

    /** @return array{0: float, 1: float} */
    private static function project(array $latLon): array
    {
        [$lat, $lon] = $latLon;
        $x = ($lon - self::LON[0]) / (self::LON[1] - self::LON[0]) * self::WIDTH;
        $y = (self::LAT[1] - $lat) / (self::LAT[1] - self::LAT[0]) * self::HEIGHT;

        return [round($x, 1), round($y, 1)];
    }
}
