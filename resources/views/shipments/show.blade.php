@extends('layouts.app')
@section('title', $shipment->code)

@section('content')
<div class="page-head">
    <div>
        <div class="row">
            <h1 class="mono">{{ $shipment->code }}</h1>
            @include('partials.status', ['status' => $shipment->status])
            @if ($shipment->is_return)<span class="badge badge-warning">Chuyển hoàn</span>@endif
        </div>
        <p>Tạo lúc {{ $shipment->created_at->format('H:i, d/m/Y') }} · {{ $shipment->service->label() }} · {{ $shipment->origin->province }} → {{ $shipment->destination->province }}</p>
    </div>
    <div class="row">
        <a class="btn" href="{{ route('shipments.label', $shipment) }}" target="_blank"><x-icon name="printer" :size="16" />In phiếu gửi</a>
        @if ($canModify)
            <a class="btn" href="{{ route('shipments.edit', $shipment) }}"><x-icon name="edit" :size="16" />Sửa</a>
            <form method="post" action="{{ route('shipments.cancel', $shipment) }}" class="inline" onsubmit="return confirm('Hủy bưu gửi {{ $shipment->code }}? Thao tác này không hoàn tác được.')">
                @csrf
                <button class="btn btn-danger"><x-icon name="x" :size="16" />Hủy đơn</button>
            </form>
        @endif
    </div>
</div>

<div class="split">
    <div class="stack">
        <div class="card">
            <div class="card-body">@include('partials.stepper', ['status' => $shipment->status])</div>
            <div class="card-body" style="border-top:1px solid var(--line)">
                <div class="stat-label" style="margin-bottom:14px">Tuyến dự kiến</div>
                @include('partials.route', ['route' => $shipment->planned_route, 'offices' => $routeOffices, 'current' => $shipment->current_office_id, 'finished' => in_array($shipment->status, [\App\Enums\ShipmentStatus::Delivered, \App\Enums\ShipmentStatus::Returned], true)])
            </div>
            <div class="card-foot grid grid-3" style="gap:12px">
                <div><div class="small faint">{{ $shipment->delivered_at ? 'Đã giao lúc' : 'Dự kiến giao' }}</div><strong>{{ ($shipment->delivered_at ?? $shipment->predicted_delivery_at)->format('H:i, d/m/Y') }}</strong>
                    @if ($shipment->delivered_at)
                        <div class="small {{ $shipment->delivered_at->lte($shipment->predicted_delivery_at) ? 'trend-up' : 'faint' }}">{{ $shipment->delivered_at->lte($shipment->predicted_delivery_at) ? 'Đúng hẹn' : 'Trễ so với dự kiến' }}</div>
                    @endif
                </div>
                <div><div class="small faint">Đang ở</div><strong>{{ $shipment->currentOffice?->name ?? '—' }}</strong></div>
                <div><div class="small faint">Phát không thành công</div><strong>{{ $shipment->failed_attempts }} / 3 lần</strong></div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Lịch sử xử lý</h2><p>{{ $shipment->events->count() }} sự kiện, ghi lại người và bưu cục thao tác</p></div></div>
            <div class="card-body">@include('partials.timeline', ['events' => $shipment->events])</div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="wallet" /><h2>Cước phí</h2></div></div>
            <div class="card-body">
                <table class="fee-table">
                    <tr><td class="muted">Khối lượng thực</td><td class="right">{{ number_format($shipment->weight_grams, 0, ',', '.') }} g</td></tr>
                    @if ($shipment->length_cm && $shipment->width_cm && $shipment->height_cm)
                        <tr><td class="muted">Kích thước</td><td class="right">{{ $shipment->length_cm }} × {{ $shipment->width_cm }} × {{ $shipment->height_cm }} cm</td></tr>
                    @endif
                    <tr><td class="muted">Khối lượng tính cước</td><td class="right">{{ number_format($shipment->chargeable_weight_grams, 0, ',', '.') }} g</td></tr>
                    <tr><td class="muted">Cước vận chuyển</td><td class="right">{{ \App\Support\Money::vnd($shipment->shipping_fee) }}</td></tr>
                    <tr><td class="muted">Phí thu hộ</td><td class="right">{{ \App\Support\Money::vnd($shipment->cod_fee) }}</td></tr>
                    <tr><td class="muted">Phí bảo hiểm</td><td class="right">{{ \App\Support\Money::vnd($shipment->insurance_fee) }}</td></tr>
                    <tr class="total"><td>Tổng cước</td><td class="right">{{ \App\Support\Money::vnd($shipment->total_fee) }}</td></tr>
                </table>
            </div>
            @if ($shipment->cod_amount)
                <div class="card-foot">
                    <div class="row-between"><span class="muted">Thu hộ từ người nhận</span><strong>{{ \App\Support\Money::vnd($shipment->cod_amount) }}</strong></div>
                    <div class="row-between small" style="margin-top:6px">
                        <span class="faint">Tình trạng</span>
                        @if ($shipment->is_return)
                            <span class="badge badge-muted">Không thu, hàng chuyển hoàn</span>
                        @elseif ($shipment->codRemittance)
                            <span class="badge badge-success">Đã nộp về bưu cục {{ $shipment->codRemittance->created_at->format('d/m') }}</span>
                        @elseif ($shipment->cod_collected_at)
                            <span class="badge badge-warning">Bưu tá đã thu {{ $shipment->cod_collected_at->format('H:i d/m') }}</span>
                        @else
                            <span class="badge badge-muted">Chưa thu</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="users" /><h2>Người gửi, người nhận</h2></div></div>
            <div class="card-body stack">
                @foreach ([['Người gửi', 'sender', 'home', 'blue'], ['Người nhận', 'receiver', 'map-pin', 'green']] as [$label, $p, $icon, $tone])
                    <div class="row" style="align-items:flex-start;flex-wrap:nowrap">
                        <span class="chip chip-sm chip-{{ $tone }}"><x-icon :name="$icon" :size="15" /></span>
                        <div>
                            <div class="small faint">{{ $label }}</div>
                            <strong>{{ $shipment->{$p.'_name'} }}</strong> · <span class="muted">{{ $shipment->{$p.'_phone'} }}</span>
                            <div class="small muted">{{ $shipment->{$p.'_address'} }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card-foot">
                <dl class="info" style="grid-template-columns:90px 1fr">
                    <dt>Nội dung</dt><dd>{{ $shipment->content ?? '—' }}</dd>
                    <dt>Ghi chú</dt><dd>{{ $shipment->note ?? '—' }}</dd>
                </dl>
            </div>
        </div>

        @if ($shipment->tasks->isNotEmpty())
            <div class="card">
                <div class="card-head"><div class="title"><x-icon name="bike" /><h2>Lượt bưu tá</h2></div></div>
                @foreach ($shipment->tasks->sortByDesc('id') as $task)
                    <div class="task-card" style="grid-template-columns:1fr auto;padding:12px 20px">
                        <div>
                            <strong>{{ $task->type->label() }}</strong> · {{ $task->postman->name }}
                            <div class="small faint">{{ $task->created_at->format('H:i d/m') }}@if ($task->failure_reason) · {{ $task->failure_reason }}@endif</div>
                        </div>
                        @if (! $task->completed_at)
                            <span class="badge badge-info">Đang làm</span>
                        @elseif ($task->result === 'failed')
                            <span class="badge badge-danger">Không thành công</span>
                        @else
                            <span class="badge badge-success">Xong</span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
