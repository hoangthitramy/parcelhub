<?php

namespace App\Http\Controllers;

use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Http\Requests\QuoteRequest;
use App\Models\Office;
use App\Models\Shipment;
use App\Services\FeeCalculator;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang không cần đăng nhập: tra cứu mã vận đơn và báo giá. */
class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', ['offices' => $this->offices(), 'stats' => $this->stats()]);
    }

    public function track(Request $request): View
    {
        $code = strtoupper(trim((string) $request->query('code')));
        $shipment = $code === '' ? null : Shipment::with(['events.office', 'origin', 'destination', 'currentOffice'])
            ->where('code', $code)->first();

        return view('public.track', [
            'code' => $code,
            'shipment' => $shipment,
            'routeOffices' => $shipment ? Office::whereIn('id', $shipment->planned_route)->get()->keyBy('id') : collect(),
        ]);
    }

    public function quote(QuoteRequest $request, ShipmentService $shipments): View
    {
        $quote = $shipments->quote($request->validated());

        return view('public.home', [
            'offices' => $this->offices(),
            'stats' => $this->stats(),
            'quote' => $quote,
            'zoneLabel' => FeeCalculator::ZONE_LABELS[$quote['zone']],
            'service' => ServiceType::from($request->validated('service')),
            'routeOffices' => Office::whereIn('id', $quote['route'])->get()->keyBy('id'),
        ]);
    }

    /** Vài con số cho phần giới thiệu ở trang chủ, cache 10 phút. */
    private function stats(): array
    {
        return cache()->remember('home-stats', 600, function () {
            $delivered = Shipment::where('status', ShipmentStatus::Delivered)->whereNotNull('predicted_delivery_at');

            return [
                'shipments' => Shipment::count(),
                'offices' => Office::where('is_active', true)->count(),
                'provinces' => Office::where('is_active', true)->distinct('province')->count('province'),
                'on_time' => ($total = (clone $delivered)->count())
                    ? round((clone $delivered)->whereColumn('delivered_at', '<=', 'predicted_delivery_at')->count() / $total * 100)
                    : 0,
            ];
        });
    }

    private function offices()
    {
        return Office::where('is_active', true)
            ->orderByRaw("case region when 'north' then 0 when 'central' then 1 else 2 end")
            ->orderByRaw("case type when 'post_office' then 0 else 1 end")
            ->orderBy('name')->get();
    }
}
