<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\QuoteRequest;
use App\Http\Requests\ShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Office;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    /** Tra cứu hành trình công khai theo mã vận đơn. */
    public function track(string $code): ShipmentResource
    {
        $shipment = Shipment::with(['events.office', 'origin', 'destination', 'currentOffice'])
            ->where('code', strtoupper($code))->firstOrFail();

        return new ShipmentResource($shipment, public: true);
    }

    /** Báo giá: cước + tuyến + giờ giao dự kiến, không tạo đơn. */
    public function quote(QuoteRequest $request): JsonResponse
    {
        $quote = $this->shipments->quote($request->validated());
        $offices = Office::whereIn('id', $quote['route'])->get(['id', 'code', 'name'])->keyBy('id');

        return response()->json(['data' => [
            'zone' => $quote['zone'],
            'chargeable_weight_grams' => $quote['chargeable_weight_grams'],
            'fee' => [
                'shipping' => $quote['shipping_fee'],
                'cod' => $quote['cod_fee'],
                'insurance' => $quote['insurance_fee'],
                'total' => $quote['total_fee'],
            ],
            'route' => array_map(fn ($id) => $offices[$id], $quote['route']),
            'transit_hours' => $quote['transit_hours'],
            'predicted_delivery_at' => $quote['predicted_at']->toIso8601String(),
        ]]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $shipments = Shipment::with(['origin', 'destination'])
            ->when($user->role === Role::Customer, fn ($q) => $q->where('customer_id', $user->id))
            ->when($user->role === Role::Receptionist, fn ($q) => $q->where('origin_office_id', $user->office_id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(20);

        return ShipmentResource::collection($shipments);
    }

    public function store(ShipmentRequest $request): JsonResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return (new ShipmentResource($shipment->load(['origin', 'destination'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, Shipment $shipment): ShipmentResource
    {
        $this->authorizeOwner($request, $shipment);

        return new ShipmentResource($shipment->load(['events.office', 'origin', 'destination', 'currentOffice']));
    }

    public function update(ShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->authorizeOwner($request, $shipment);

        return new ShipmentResource($this->shipments->update($shipment, $request->validated(), $request->user())->load(['origin', 'destination']));
    }

    public function cancel(Request $request, Shipment $shipment): ShipmentResource
    {
        $this->authorizeOwner($request, $shipment);
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:255']])['reason'] ?? null;

        return new ShipmentResource($this->shipments->cancel($shipment, $request->user(), $reason)->load(['origin', 'destination']));
    }

    private function authorizeOwner(Request $request, Shipment $shipment): void
    {
        $user = $request->user();

        $visible = match ($user->role) {
            Role::Customer => $shipment->customer_id === $user->id,
            Role::Receptionist => $shipment->origin_office_id === $user->office_id,
            Role::Admin => true,
            default => false,
        };

        abort_unless($visible, 404);
    }
}
