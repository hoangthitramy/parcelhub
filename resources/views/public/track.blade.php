@extends('layouts.public')
@section('title', 'Tra cứu '.$code)

@section('content')
<div class="wrap" style="padding-top:32px;padding-bottom:56px">
    <form class="track-box" method="get" action="{{ route('track') }}" style="margin:0 0 24px;max-width:none">
        <div class="input-icon">
            <x-icon name="search" />
            <input name="code" value="{{ $code }}" placeholder="Nhập mã vận đơn" aria-label="Mã vận đơn" required>
        </div>
        <button class="btn btn-primary btn-lg">Tra cứu</button>
    </form>

    @if ($code === '')
        <div class="card">@include('partials.empty', ['icon' => 'search', 'title' => 'Nhập mã vận đơn để tra cứu', 'text' => 'Mã vận đơn có dạng PH + 11 chữ số, in trên phiếu gửi.'])</div>
    @elseif (! $shipment)
        <div class="card">@include('partials.empty', ['icon' => 'alert', 'title' => 'Không tìm thấy mã '.$code, 'text' => 'Vui lòng kiểm tra lại mã trên phiếu gửi.'])</div>
    @else
        <div class="stack">
            <div class="card">
                <div class="card-body">
                    <div class="row-between" style="align-items:flex-start">
                        <div>
                            <div class="row"><h1 class="mono">{{ $shipment->code }}</h1>
                                @include('partials.status', ['status' => $shipment->status])
                                @if ($shipment->is_return)<span class="badge badge-warning">Chuyển hoàn</span>@endif
                            </div>
                            <p class="muted" style="margin-top:6px">{{ $shipment->origin->province }} → {{ $shipment->destination->province }} · {{ $shipment->service->label() }} · {{ number_format($shipment->weight_grams, 0, ',', '.') }} g</p>
                        </div>
                        <div class="right">
                            <div class="stat-label">{{ $shipment->delivered_at ? 'Đã giao lúc' : 'Dự kiến giao' }}</div>
                            <div class="stat-value" style="font-size:20px">{{ ($shipment->delivered_at ?? $shipment->predicted_delivery_at)->format('H:i, d/m/Y') }}</div>
                        </div>
                    </div>
                    <div style="margin-top:28px">@include('partials.stepper', ['status' => $shipment->status])</div>
                </div>
                <div class="card-foot grid grid-3" style="gap:12px">
                    <div class="row"><span class="chip chip-sm chip-blue"><x-icon name="map-pin" :size="15" /></span><div><div class="small faint">Vị trí hiện tại</div><strong>{{ $shipment->currentOffice?->name ?? ($shipment->status->isFinal() ? 'Đã kết thúc' : 'Trên đường vận chuyển') }}</strong></div></div>
                    <div class="row"><span class="chip chip-sm chip-violet"><x-icon name="users" :size="15" /></span><div><div class="small faint">Người nhận</div><strong>{{ \Illuminate\Support\Str::mask($shipment->receiver_name, '*', 2, -3) }}</strong></div></div>
                    <div class="row"><span class="chip chip-sm chip-orange"><x-icon name="clock" :size="15" /></span><div><div class="small faint">Gửi lúc</div><strong>{{ $shipment->created_at->format('H:i, d/m/Y') }}</strong></div></div>
                </div>
            </div>

            <div class="grid" style="grid-template-columns:minmax(0,1fr) 340px;align-items:start">
                <div class="card">
                    <div class="card-head"><div><h2>Hành trình</h2><p>{{ $shipment->events->count() }} cập nhật, mới nhất ở trên cùng</p></div></div>
                    <div class="card-body">@include('partials.timeline', ['events' => $shipment->events])</div>
                </div>
                <div class="card">
                    <div class="card-head"><h2>Tuyến dự kiến</h2></div>
                    <div class="card-body">
                        @php($pos = array_search((int) $shipment->current_office_id, array_map('intval', $shipment->planned_route), true))
                        <div class="route-compact">
                            @foreach ($shipment->planned_route as $i => $id)
                                @php($o = $routeOffices[$id] ?? null)
                                <div @class(['leg', 'hub' => $o?->isHub()])>
                                    <span class="pin" @if ($shipment->status->isFinal() || ($pos !== false && $i < $pos)) style="background:var(--brand)" @endif></span>
                                    <div><strong>{{ $o?->name }}</strong><div class="small faint">@if ($pos === $i && ! $shipment->status->isFinal())Hàng đang ở đây @else{{ $o?->isHub() ? 'Trung tâm khai thác' : $o?->province }}@endif</div></div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
