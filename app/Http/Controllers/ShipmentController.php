<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\ServiceType;
use App\Enums\ShipmentStatus;
use App\Http\Requests\ShipmentRequest;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Support\Barcode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Tạo, sửa, hủy bưu gửi (khách hàng, nhân viên quầy, admin). */
class ShipmentController extends Controller
{
    /** Các tab lọc nhanh ở danh sách: nhãn và những trạng thái thuộc nhóm. */
    public const GROUPS = [
        'waiting' => ['Chờ lấy hàng', ['created']],
        'moving' => ['Đang vận chuyển', ['picked_up', 'at_office', 'in_bag', 'in_transit']],
        'delivering' => ['Đang phát', ['out_for_delivery']],
        'done' => ['Đã giao', ['delivered']],
        'closed' => ['Hoàn, hủy', ['returned', 'cancelled']],
    ];

    public function __construct(private readonly ShipmentService $shipments) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $group = $request->query('group');

        $query = $this->visibleTo($user)
            ->with(['origin', 'destination'])
            ->when(isset(self::GROUPS[$group]), fn (Builder $q) => $q->whereIn('status', self::GROUPS[$group][1]))
            ->when($request->query('status'), fn (Builder $q, $s) => $q->where('status', $s))
            ->when($request->query('q'), fn (Builder $q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")
                ->orWhere('receiver_name', 'like', "%{$term}%")
                ->orWhere('receiver_phone', 'like', "%{$term}%")))
            ->latest();

        return view('shipments.index', [
            'shipments' => $query->paginate(15)->withQueryString(),
            'statuses' => ShipmentStatus::cases(),
            'groups' => self::GROUPS,
            'counts' => $this->visibleTo($user)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('shipments.form', [
            'shipment' => null,
            'offices' => $this->offices(),
            'services' => ServiceType::cases(),
            'defaults' => $this->defaults($request->user()),
        ]);
    }

    public function store(ShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->shipments->create($request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)
            ->with('success', "Đã tạo bưu gửi {$shipment->code}, cước ".number_format($shipment->total_fee, 0, ',', '.').' đ.');
    }

    public function show(Request $request, Shipment $shipment): View
    {
        $this->authorizeView($request->user(), $shipment);
        $shipment->load(['events.office', 'origin', 'destination', 'currentOffice', 'tasks.postman', 'codRemittance']);

        return view('shipments.show', [
            'shipment' => $shipment,
            'routeOffices' => Office::whereIn('id', $shipment->planned_route)->get()->keyBy('id'),
            'canModify' => $this->shipments->canModify($shipment, $request->user()),
        ]);
    }

    /** Phiếu gửi khổ A6 để in dán lên kiện hàng. */
    public function label(Request $request, Shipment $shipment): View
    {
        $this->authorizeView($request->user(), $shipment);
        $shipment->load(['origin', 'destination']);

        return view('shipments.label', [
            'shipment' => $shipment,
            'barcode' => Barcode::svg($shipment->code),
            'routeOffices' => Office::whereIn('id', $shipment->planned_route)->get()->keyBy('id'),
        ]);
    }

    public function edit(Request $request, Shipment $shipment): View
    {
        abort_unless($this->shipments->canModify($shipment, $request->user()), 403, 'Bưu gửi không còn sửa được.');

        return view('shipments.form', [
            'shipment' => $shipment,
            'offices' => $this->offices(),
            'services' => ServiceType::cases(),
            'defaults' => [],
        ]);
    }

    public function update(ShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipments->update($shipment, $request->validated(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Đã cập nhật bưu gửi và tính lại cước.');
    }

    public function cancel(Request $request, Shipment $shipment): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:255']])['reason'] ?? null;
        $this->shipments->cancel($shipment, $request->user(), $reason);

        return redirect()->route('shipments.show', $shipment)->with('success', 'Đã hủy bưu gửi.');
    }

    /** @return Builder<Shipment> */
    private function visibleTo(User $user): Builder
    {
        return match ($user->role) {
            Role::Customer => Shipment::where('customer_id', $user->id),
            Role::Receptionist => Shipment::where('origin_office_id', $user->office_id),
            default => Shipment::query(),
        };
    }

    private function authorizeView(User $user, Shipment $shipment): void
    {
        abort_unless($this->visibleTo($user)->whereKey($shipment->id)->exists(), 404);
    }

    private function offices()
    {
        return Office::where('is_active', true)
            ->orderByRaw("case region when 'north' then 0 when 'central' then 1 else 2 end")
            ->orderByRaw("case type when 'post_office' then 0 else 1 end")
            ->orderBy('name')->get();
    }

    /** @return array<string, mixed> */
    private function defaults(User $user): array
    {
        return match ($user->role) {
            Role::Customer => ['sender_name' => $user->name, 'sender_phone' => $user->phone],
            Role::Receptionist => ['origin_office_id' => $user->office_id],
            default => [],
        };
    }
}
