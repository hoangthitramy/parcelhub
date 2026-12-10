<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\NetworkLink;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\User;
use App\Services\AssignmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Giao việc cho bưu tá và lập chuyến xe. */
class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $assignments) {}

    public function index(): View
    {
        $postmen = User::where('role', Role::Postman)->where('is_active', true)->get()->groupBy('office_id');

        return view('admin.assignments', [
            'pickups' => Shipment::with('origin')->where('status', ShipmentStatus::Created)
                ->whereDoesntHave('tasks', fn ($q) => $q->whereNull('completed_at'))
                ->oldest()->get(),
            'deliveries' => Shipment::with('destination')->where('status', ShipmentStatus::AtOffice)
                ->whereColumn('current_office_id', 'destination_office_id')
                ->orderBy('predicted_delivery_at')->get(),
            'postmen' => $postmen,
            'drivers' => User::where('role', Role::Driver)->where('is_active', true)->orderBy('name')->get(),
            'links' => NetworkLink::with(['from', 'to'])->where('is_active', true)->get(),
            'trips' => Trip::with(['from', 'to', 'driver'])->withCount('bags')
                ->where('status', '!=', TripStatus::Arrived)->orderBy('scheduled_at')->get(),
        ]);
    }

    public function pickup(Request $request): RedirectResponse
    {
        [$shipment, $postman] = $this->resolve($request);
        $this->assignments->assignPickup($shipment, $postman, $request->user());

        return back()->with('success', "Đã giao thu gom {$shipment->code} cho {$postman->name}.");
    }

    public function delivery(Request $request): RedirectResponse
    {
        [$shipment, $postman] = $this->resolve($request);
        $this->assignments->assignDelivery($shipment, $postman, $request->user());

        return back()->with('success', "Đã giao phát {$shipment->code} cho {$postman->name}.");
    }

    public function trip(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'link_id' => ['required', 'integer', 'exists:network_links,id'],
            'driver_id' => ['required', 'integer', 'exists:users,id'],
            'vehicle_plate' => ['required', 'string', 'max:20'],
            'scheduled_at' => ['required', 'date'],
        ]);

        $link = NetworkLink::findOrFail($data['link_id']);
        $trip = $this->assignments->scheduleTrip(
            $link->from_office_id,
            $link->to_office_id,
            User::findOrFail($data['driver_id']),
            $data['vehicle_plate'],
            CarbonImmutable::parse($data['scheduled_at']),
            $request->user(),
        );

        return back()->with('success', "Đã lập chuyến {$trip->code}.");
    }

    /** @return array{Shipment, User} */
    private function resolve(Request $request): array
    {
        $data = $request->validate([
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'postman_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        return [Shipment::findOrFail($data['shipment_id']), User::findOrFail($data['postman_id'])];
    }
}
