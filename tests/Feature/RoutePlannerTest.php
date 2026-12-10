<?php

namespace Tests\Feature;

use App\Enums\ServiceType;
use App\Models\NetworkLink;
use App\Models\Office;
use App\Services\RoutePlanner;
use App\Support\DomainException;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class RoutePlannerTest extends TestCase
{
    private function codes(array $route): array
    {
        return array_map(fn ($id) => Office::find($id)->code, $route);
    }

    public function test_picks_fastest_path_rather_than_fewest_hops(): void
    {
        $route = app(RoutePlanner::class)->shortestPath($this->office('HN-CG')->id, $this->office('HCM-Q1')->id);

        // Đi qua Đà Nẵng (14 + 16 giờ) nhanh hơn tuyến thẳng Hà Nội – TP.HCM (32 giờ).
        $this->assertSame(['HN-CG', 'HUB-HN', 'HUB-DN', 'HUB-HCM', 'HCM-Q1'], $this->codes($route));
    }

    public function test_reroutes_when_a_link_is_suspended(): void
    {
        NetworkLink::where('from_office_id', $this->office('HUB-HN')->id)
            ->where('to_office_id', $this->office('HUB-DN')->id)
            ->update(['is_active' => false]);

        $route = app(RoutePlanner::class)->shortestPath($this->office('HN-CG')->id, $this->office('HCM-Q1')->id);

        $this->assertSame(['HN-CG', 'HUB-HN', 'HUB-HCM', 'HCM-Q1'], $this->codes($route));
    }

    public function test_throws_when_destination_is_unreachable(): void
    {
        NetworkLink::where('to_office_id', $this->office('CT-NK')->id)->update(['is_active' => false]);

        $this->expectException(DomainException::class);
        app(RoutePlanner::class)->shortestPath($this->office('HN-CG')->id, $this->office('CT-NK')->id);
    }

    public function test_eta_adds_pickup_handling_and_last_mile(): void
    {
        $start = CarbonImmutable::parse('2026-12-01 08:00');
        $plan = app(RoutePlanner::class)->plan($this->office('HN-CG')->id, $this->office('HCM-Q1')->id, ServiceType::Standard, $start);

        // 32 giờ chạy xe + 3 điểm trung chuyển × 6 giờ + 8 giờ phát + 6 giờ thu gom.
        $this->assertSame(32.0, $plan['transit_hours']);
        $this->assertSame(64.0, (float) $plan['total_hours']);
        $this->assertEquals($start->addHours(64), $plan['predicted_at']);
    }
}
