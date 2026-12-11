<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\Trip;
use App\Services\CodService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang tổng quan của admin. */
class ReportController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): View
    {
        $days = in_array((int) $request->query('days'), [7, 14, 30], true) ? (int) $request->query('days') : 14;
        $to = CarbonImmutable::today();
        $from = $to->subDays($days - 1);

        return view('admin.reports', [
            'days' => $days,
            'from' => $from,
            'to' => $to,
            'report' => $reports->summary($from, $to),
            'live' => [
                'trips' => Trip::where('status', TripStatus::InTransit)->count(),
                'scheduled' => Trip::where('status', TripStatus::Scheduled)->count(),
                'delivering' => Shipment::where('status', ShipmentStatus::OutForDelivery)->count(),
                'unassigned' => Shipment::where('status', ShipmentStatus::Created)
                    ->whereDoesntHave('tasks', fn ($q) => $q->whereNull('completed_at'))->count(),
                'cod_held' => app(CodService::class)->totalHeld(),
                'late' => Shipment::whereNotIn('status', [ShipmentStatus::Delivered, ShipmentStatus::Returned, ShipmentStatus::Cancelled])
                    ->where('predicted_delivery_at', '<', now())->count(),
            ],
        ]);
    }
}
