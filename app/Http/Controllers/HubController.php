<?php

namespace App\Http\Controllers;

use App\Enums\BagStatus;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Bag;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\Trip;
use App\Services\HubService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Khai thác tại bưu cục: nhập kho, chia chọn, đóng túi, bàn giao lên xe. */
class HubController extends Controller
{
    public function __construct(private readonly HubService $hub) {}

    public function index(Request $request): View
    {
        $office = $request->user()->office;

        return view('hub.index', [
            'office' => $office,
            'awaitingInbound' => Shipment::where('status', ShipmentStatus::PickedUp)
                ->where('origin_office_id', $office->id)->latest('updated_at')->get(),
            'arrivedBags' => Bag::with(['origin', 'trip'])->withCount('shipments')
                ->where('destination_office_id', $office->id)
                ->whereIn('status', [BagStatus::Arrived, BagStatus::InTransit, BagStatus::HandedOver])
                ->orderByRaw("case when status = 'arrived' then 0 else 1 end")->get(),
            'sorting' => $this->hub->sortingPlan($office),
            'nextHops' => Office::whereIn('id', $office->outgoingLinks()->where('is_active', true)->pluck('to_office_id'))->get()->keyBy('id'),
            'bags' => Bag::with(['destination', 'trip'])->withCount('shipments')
                ->where('origin_office_id', $office->id)
                ->whereIn('status', [BagStatus::Open, BagStatus::Sealed, BagStatus::HandedOver])
                ->latest()->get(),
        ]);
    }

    public function receiveShipment(Request $request): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'string', 'max:20']])['code'];
        $shipment = $this->hub->receiveShipment($code, $request->user());

        return back()->with('success', "Đã nhập {$shipment->code}.");
    }

    public function receiveBag(Request $request, Bag $bag): RedirectResponse
    {
        $this->hub->receiveBag($bag, $request->user());

        return back()->with('success', "Đã nhập túi {$bag->code}, hàng chuyển sang chờ chia chọn.");
    }

    public function openBag(Request $request): RedirectResponse
    {
        $data = $request->validate(['destination_office_id' => ['required', 'integer', 'exists:offices,id']]);
        $user = $request->user();
        $bag = $this->hub->openBag($user->office, (int) $data['destination_office_id'], $user);

        return redirect()->route('hub.bags.show', $bag)->with('success', "Đã mở túi {$bag->code}. Quét mã bưu gửi để đóng vào túi.");
    }

    public function showBag(Request $request, Bag $bag): View
    {
        abort_unless($bag->origin_office_id === $request->user()->office_id, 404);
        $bag->load(['shipments.destination', 'origin', 'destination', 'trip.driver']);

        return view('hub.bag', [
            'bag' => $bag,
            'candidates' => Shipment::where('status', ShipmentStatus::AtOffice)
                ->where('current_office_id', $bag->origin_office_id)->get()
                ->filter(fn (Shipment $s) => $s->nextHopId() === $bag->destination_office_id),
            'trips' => Trip::with('driver')->where('status', TripStatus::Scheduled)
                ->where('from_office_id', $bag->origin_office_id)
                ->where('to_office_id', $bag->destination_office_id)
                ->orderBy('scheduled_at')->get(),
        ]);
    }

    public function addToBag(Request $request, Bag $bag): RedirectResponse
    {
        $codes = $request->validate(['code' => ['required']])['code'];

        foreach ((array) $codes as $code) {
            $this->hub->addToBag($bag, $code, $request->user());
        }

        return back()->with('success', 'Đã đóng '.count((array) $codes).' bưu gửi vào túi.');
    }

    public function removeFromBag(Request $request, Bag $bag, Shipment $shipment): RedirectResponse
    {
        $this->hub->removeFromBag($bag, $shipment, $request->user());

        return back()->with('success', "Đã lấy {$shipment->code} ra khỏi túi.");
    }

    public function sealBag(Request $request, Bag $bag): RedirectResponse
    {
        $this->hub->sealBag($bag, $request->user());

        return back()->with('success', 'Đã niêm phong túi.');
    }

    public function handOver(Request $request, Bag $bag): RedirectResponse
    {
        $data = $request->validate(['trip_id' => ['required', 'integer', 'exists:trips,id']]);
        $this->hub->handOver($bag, Trip::findOrFail($data['trip_id']), $request->user());

        return redirect()->route('hub.index')->with('success', "Đã bàn giao túi {$bag->code} lên xe.");
    }
}
