<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Models\Incident;
use App\Models\NetworkLink;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Màn hình của tài xế: xuất bến, báo đến nơi, báo sự cố. */
class DriverController extends Controller
{
    public function __construct(private readonly TripService $trips) {}

    public function index(Request $request): View
    {
        $trips = Trip::with(['from', 'to', 'incidents'])->withCount('bags')
            ->where('driver_id', $request->user()->id)
            ->orderByRaw("case status when 'in_transit' then 0 when 'scheduled' then 1 else 2 end")
            ->orderByDesc('scheduled_at')
            ->limit(30)
            ->get();

        return view('driver.index', [
            'active' => $trips->where('status', '!=', TripStatus::Arrived),
            'history' => $trips->where('status', TripStatus::Arrived)->take(10),
        ]);
    }

    public function show(Request $request, Trip $trip): View
    {
        abort_unless($trip->driver_id === $request->user()->id, 404);
        $trip->load(['from', 'to', 'driver', 'incidents', 'bags' => fn ($q) => $q->with('origin')->withCount('shipments')]);

        return view('driver.trip', [
            'trip' => $trip,
            'link' => NetworkLink::where('from_office_id', $trip->from_office_id)->where('to_office_id', $trip->to_office_id)->first(),
            'incidentTypes' => Incident::TYPES,
        ]);
    }

    public function depart(Request $request, Trip $trip): RedirectResponse
    {
        $this->trips->depart($trip, $request->user());

        return back()->with('success', 'Đã xuất bến. Chúc chuyến đi an toàn.');
    }

    public function arrive(Request $request, Trip $trip): RedirectResponse
    {
        $this->trips->arrive($trip, $request->user());

        return back()->with('success', 'Đã xác nhận đến nơi. Bưu cục nhận sẽ nhập túi.');
    }

    public function incident(Request $request, Trip $trip): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Incident::TYPES))],
            'delay_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $this->trips->reportIncident($trip, $request->user(), $data['type'], (int) $data['delay_minutes'], $data['description']);

        return back()->with('success', 'Đã báo sự cố. Thời gian giao dự kiến của hàng trên xe đã được cập nhật.');
    }
}
