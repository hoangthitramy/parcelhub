@extends('layouts.app')
@section('title', 'Việc hôm nay')

@php
    $codTotal = $deliveries->sum(fn ($t) => $t->shipment->codToCollect());
    $doneOk = $done->where('result', 'done')->count();
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ now()->locale('vi')->translatedFormat('l, d/m/Y') }}</div>
        <h1>Việc hôm nay</h1>
        <p>{{ $pickups->count() }} điểm lấy hàng · {{ $deliveries->count() }} bưu gửi cần phát</p>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:18px">
    <div class="card stat"><span class="chip chip-amber"><x-icon name="home" /></span><div><div class="stat-label">Cần lấy hàng</div><div class="stat-value">{{ $pickups->count() }}</div></div></div>
    <div class="card stat"><span class="chip chip-blue"><x-icon name="bike" /></span><div><div class="stat-label">Cần phát</div><div class="stat-value">{{ $deliveries->count() }}</div></div></div>
    <div class="card stat"><span class="chip chip-green"><x-icon name="wallet" /></span><div><div class="stat-label">Tiền thu hộ phải thu</div><div class="stat-value">{{ \App\Support\Money::vnd($codTotal) }}</div></div></div>
    <div class="card stat"><span class="chip chip-violet"><x-icon name="check" /></span><div><div class="stat-label">Đã xong hôm nay</div><div class="stat-value">{{ $doneOk }}<span class="faint" style="font-size:15px"> / {{ $done->count() }}</span></div></div></div>
</div>

<div class="grid grid-2" style="align-items:start">
    <div class="card">
        <div class="card-head"><div class="title"><span class="chip chip-sm chip-amber"><x-icon name="home" :size="15" /></span><div><h2>Thu gom</h2><p>Lấy hàng xong thì mang về bưu cục để nhập kho.</p></div></div></div>
        @forelse ($pickups as $task)
            @php($s = $task->shipment)
            <div class="task-card">
                <span class="chip chip-sm chip-amber"><x-icon name="box" :size="15" /></span>
                <div>
                    <div class="row"><strong>{{ $s->sender_name }}</strong><a class="mono small" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a></div>
                    <div class="addr"><x-icon name="map-pin" :size="14" />{{ $s->sender_address }}</div>
                    <div class="row small muted" style="margin-top:6px">
                        <a href="tel:{{ $s->sender_phone }}"><x-icon name="phone" :size="13" /> {{ $s->sender_phone }}</a>
                        <span>· {{ $s->content ?? 'Hàng hóa' }}, {{ number_format($s->weight_grams, 0, ',', '.') }} g</span>
                    </div>
                </div>
                <form method="post" action="{{ route('postman.pickup', $task) }}">@csrf<button class="btn btn-primary btn-sm"><x-icon name="check" :size="15" />Đã lấy hàng</button></form>
            </div>
        @empty
            @include('partials.empty', ['icon' => 'home', 'title' => 'Không có điểm lấy hàng', 'text' => 'Đơn mới được phân công sẽ hiện ở đây.'])
        @endforelse
    </div>

    <div class="card">
        <div class="card-head"><div class="title"><span class="chip chip-sm chip-blue"><x-icon name="bike" :size="15" /></span><div><h2>Phát hàng</h2><p>Không phát được thì ghi lý do. Sau 3 lần hệ thống tự chuyển hoàn.</p></div></div></div>
        @forelse ($deliveries as $task)
            @php($s = $task->shipment)
            <div class="task-card">
                <span class="chip chip-sm chip-blue"><x-icon name="map-pin" :size="15" /></span>
                <div>
                    <div class="row">
                        <strong>{{ $s->receiver_name }}</strong><a class="mono small" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a>
                        @if ($s->is_return)<span class="badge badge-warning">Hoàn</span>@endif
                        @if ($s->failed_attempts)<span class="badge badge-danger">Lần {{ $s->failed_attempts + 1 }}</span>@endif
                    </div>
                    <div class="addr"><x-icon name="map-pin" :size="14" />{{ $s->receiver_address }}</div>
                    <div class="row small muted" style="margin-top:6px">
                        <a href="tel:{{ $s->receiver_phone }}"><x-icon name="phone" :size="13" /> {{ $s->receiver_phone }}</a>
                        @if ($s->codToCollect())<span>· Thu hộ <strong style="color:var(--ink)">{{ \App\Support\Money::vnd($s->codToCollect()) }}</strong></span>@endif
                    </div>
                    @if ($s->note)<div class="small" style="margin-top:6px;padding:6px 10px;border-radius:8px;background:var(--amber-50);color:var(--amber)">{{ $s->note }}</div>@endif
                    <details style="margin-top:8px">
                        <summary class="small">Không phát được?</summary>
                        <form method="post" action="{{ route('postman.fail', $task) }}" class="fail-box stack-sm">
                            @csrf
                            <select name="reason" required>
                                @foreach ($reasons as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                            <input name="note" placeholder="Ghi chú thêm (không bắt buộc)">
                            <button class="btn btn-danger btn-sm">Ghi nhận phát không thành công</button>
                        </form>
                    </details>
                </div>
                <form method="post" action="{{ route('postman.deliver', $task) }}">@csrf<button class="btn btn-success btn-sm"><x-icon name="package-check" :size="15" />Đã giao</button></form>
            </div>
        @empty
            @include('partials.empty', ['icon' => 'bike', 'title' => 'Không có bưu gửi cần phát'])
        @endforelse
    </div>
</div>

@if ($held->isNotEmpty())
    <div class="card" style="margin-top:18px">
        <div class="card-head">
            <div class="title"><span class="chip chip-sm chip-green"><x-icon name="wallet" :size="15" /></span><div><h2>Tiền thu hộ đang giữ</h2><p>Cuối ca nộp cho nhân viên bưu cục, số tiền phải khớp với sổ.</p></div></div>
            <strong style="font-size:18px">{{ \App\Support\Money::vnd($held->sum('cod_amount')) }}</strong>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã vận đơn</th><th>Người nhận</th><th>Thu lúc</th><th class="num">Số tiền</th></tr></thead>
                <tbody>
                    @foreach ($held as $s)
                        <tr><td><a class="mono" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a></td><td>{{ $s->receiver_name }}</td><td class="muted">{{ $s->cod_collected_at->format('H:i d/m') }}</td><td class="num">{{ \App\Support\Money::vnd($s->cod_amount) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@if ($done->isNotEmpty())
    <div class="card" style="margin-top:18px">
        <div class="card-head"><h2>Đã xử lý hôm nay</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Giờ</th><th>Mã vận đơn</th><th>Việc</th><th>Kết quả</th></tr></thead>
                <tbody>
                    @foreach ($done as $task)
                        <tr>
                            <td class="faint">{{ $task->completed_at->format('H:i') }}</td>
                            <td><a class="mono" href="{{ route('shipments.show', $task->shipment) }}">{{ $task->shipment->code }}</a></td>
                            <td>{{ $task->type->label() }}</td>
                            <td>@if ($task->result === 'failed')<span class="badge badge-danger">Không thành công</span> <span class="small muted">{{ $task->failure_reason }}</span>@else<span class="badge badge-success">Hoàn tất</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
