<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\CodRemittance;
use App\Models\Office;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Đối soát thu hộ tại bưu cục: xem bưu tá đang giữ bao nhiêu tiền và nhận tiền nộp. */
class CodController extends Controller
{
    public function __construct(private readonly CodService $cod) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $offices = Office::where('type', 'post_office')->orderBy('name')->get();

        if ($user->role === Role::Admin) {
            $heldByOffice = Shipment::codHeld()
                ->join('users', 'users.id', '=', 'shipments.cod_collected_by')
                ->selectRaw('users.office_id, sum(shipments.cod_amount) as amount, count(*) as total')
                ->groupBy('users.office_id')->get()->keyBy('office_id');
            $office = $offices->firstWhere('id', (int) $request->query('office'))
                ?? $offices->sortByDesc(fn ($o) => $heldByOffice[$o->id]->amount ?? 0)->first();
        } else {
            $office = $user->office;
            $heldByOffice = collect();
        }

        $postmen = $this->cod->outstanding($office);
        $selected = $postmen->firstWhere('postman.id', (int) $request->query('postman')) ?? $postmen->sortByDesc('amount')->first();

        return view('cod.index', [
            'office' => $office,
            'offices' => $offices,
            'heldByOffice' => $heldByOffice,
            'postmen' => $postmen,
            'selected' => $selected,
            'items' => $selected
                ? Shipment::codHeld()->where('cod_collected_by', $selected['postman']->id)->orderBy('cod_collected_at')->get()
                : collect(),
            'history' => CodRemittance::with(['postman', 'receiver'])->where('office_id', $office->id)->latest()->limit(10)->get(),
            'totalHeld' => $this->cod->totalHeld(),
        ]);
    }

    public function remit(Request $request, User $postman): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:200'],
        ], ['amount.required' => 'Nhập số tiền đã đếm.']);

        $remittance = $this->cod->remit($postman, $request->user(), (int) $data['amount'], $data['note'] ?? null);

        return redirect()->route('cod.index', ['office' => $postman->office_id, 'postman' => $postman->id])
            ->with('success', "Đã nhận {$remittance->shipments_count} khoản thu hộ của {$postman->name}, phiếu {$remittance->code}.");
    }

    public function receipt(Request $request, CodRemittance $remittance): View
    {
        $user = $request->user();
        abort_unless($user->role === Role::Admin || $user->office_id === $remittance->office_id, 404);
        $remittance->load(['postman', 'receiver', 'office', 'shipments']);

        return view('cod.receipt', ['remittance' => $remittance]);
    }
}
