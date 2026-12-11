<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Region;
use App\Http\Controllers\Controller;
use App\Models\NetworkLink;
use App\Models\Office;
use App\Services\PendingWork;
use App\Support\DomainException;
use App\Support\NetworkMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản lý bưu cục và tuyến xe. */
class NetworkController extends Controller
{
    public function index(): View
    {
        $offices = Office::withCount('staff')
            ->orderByRaw("case region when 'north' then 0 when 'central' then 1 else 2 end")
            ->orderBy('type')->orderBy('name')->get();
        $links = NetworkLink::with(['from', 'to'])->orderBy('from_office_id')->get();

        return view('admin.network', [
            'offices' => $offices,
            'links' => $links,
            'map' => NetworkMap::build($offices, $links),
            'regions' => Region::cases(),
        ]);
    }

    public function storeOffice(Request $request): RedirectResponse
    {
        Office::create($this->validateOffice($request));

        return back()->with('success', 'Đã thêm bưu cục.');
    }

    public function updateOffice(Request $request, Office $office): RedirectResponse
    {
        $office->update($this->validateOffice($request, $office));

        return back()->with('success', 'Đã cập nhật bưu cục '.$office->name.'.');
    }

    public function toggleOffice(Office $office, PendingWork $pending): RedirectResponse
    {
        if ($office->is_active && ($reasons = $pending->atOffice($office)) !== []) {
            throw new DomainException('Chưa thể tạm ngưng '.$office->name.': '.implode('; ', $reasons).'.');
        }
        $office->update(['is_active' => ! $office->is_active]);

        return back()->with('success', ($office->is_active ? 'Đã mở lại ' : 'Đã tạm ngưng ').$office->name.'.');
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_office_id' => ['required', 'integer', 'exists:offices,id'],
            'to_office_id' => ['required', 'integer', 'exists:offices,id', 'different:from_office_id'],
            'distance_km' => ['required', 'integer', 'min:1', 'max:3000'],
            'transit_hours' => ['required', 'numeric', 'min:0.5', 'max:96'],
            'bidirectional' => ['nullable', 'boolean'],
        ]);

        $pairs = [[$data['from_office_id'], $data['to_office_id']]];
        if ($request->boolean('bidirectional')) {
            $pairs[] = [$data['to_office_id'], $data['from_office_id']];
        }

        foreach ($pairs as [$from, $to]) {
            NetworkLink::updateOrCreate(
                ['from_office_id' => $from, 'to_office_id' => $to],
                ['distance_km' => $data['distance_km'], 'transit_hours' => $data['transit_hours'], 'is_active' => true],
            );
        }

        return back()->with('success', 'Đã lưu tuyến vận chuyển.');
    }

    public function toggleLink(NetworkLink $link): RedirectResponse
    {
        $link->update(['is_active' => ! $link->is_active]);

        return back()->with('success', $link->is_active ? 'Đã mở lại tuyến.' : 'Đã tạm ngưng tuyến. Dự đoán hành trình sẽ đi đường khác.');
    }

    /** @return array<string, mixed> */
    private function validateOffice(Request $request, ?Office $office = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('offices')->ignore($office)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['hub', 'post_office'])],
            'province' => ['required', 'string', 'max:60'],
            'region' => ['required', Rule::enum(Region::class)],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
