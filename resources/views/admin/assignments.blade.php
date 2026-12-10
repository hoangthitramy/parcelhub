@extends('layouts.app')
@section('title', 'Phân công')

@section('content')
<div class="page-head"><div><h1>Phân công công việc</h1><p>Giao thu gom và phát cho bưu tá, lập chuyến xe cho tài xế.</p></div></div>

<div class="grid grid-3" style="margin-bottom:18px">
    <div class="card stat"><span class="chip chip-amber"><x-icon name="home" /></span><div><div class="stat-label">Chờ giao thu gom</div><div class="stat-value">{{ $pickups->count() }}</div></div></div>
    <div class="card stat"><span class="chip chip-blue"><x-icon name="bike" /></span><div><div class="stat-label">Chờ giao phát</div><div class="stat-value">{{ $deliveries->count() }}</div></div></div>
    <div class="card stat"><span class="chip chip-violet"><x-icon name="truck" /></span><div><div class="stat-label">Chuyến chưa hoàn thành</div><div class="stat-value">{{ $trips->count() }}</div></div></div>
</div>

<div class="stack">
    <div class="grid grid-2">
        <div class="card">
            <div class="card-head"><div class="title"><span class="chip chip-sm chip-amber"><x-icon name="home" :size="15" /></span><div><h2>Chờ giao thu gom</h2><p>Bưu tá thuộc bưu cục gửi</p></div></div></div>
            <div class="table-wrap">
                <table>
                    <tbody>
                        @forelse ($pickups as $s)
                            <tr>
                                <td><a class="mono cell-main" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a><div class="cell-sub">{{ $s->origin->name }} · {{ \Illuminate\Support\Str::limit($s->sender_address, 34) }}</div></td>
                                <td class="right">
                                    <form method="post" action="{{ route('admin.assignments.pickup') }}" class="row" style="justify-content:flex-end">
                                        @csrf
                                        <input type="hidden" name="shipment_id" value="{{ $s->id }}">
                                        <select name="postman_id" style="width:auto">
                                            @forelse ($postmen->get($s->origin_office_id, collect()) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@empty<option value="">Chưa có bưu tá</option>@endforelse
                                        </select>
                                        <button class="btn btn-sm btn-primary">Giao</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td>@include('partials.empty', ['icon' => 'check', 'title' => 'Đã giao hết việc thu gom'])</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="title"><span class="chip chip-sm chip-blue"><x-icon name="bike" :size="15" /></span><div><h2>Chờ giao phát</h2><p>Đã về bưu cục phát</p></div></div></div>
            <div class="table-wrap">
                <table>
                    <tbody>
                        @forelse ($deliveries as $s)
                            <tr>
                                <td>
                                    <a class="mono" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a>
                                    <div class="small muted">{{ $s->destination->name }}@if ($s->failed_attempts) · đã phát lỗi {{ $s->failed_attempts }} lần @endif</div>
                                </td>
                                <td class="right">
                                    <form method="post" action="{{ route('admin.assignments.delivery') }}" class="row" style="justify-content:flex-end">
                                        @csrf
                                        <input type="hidden" name="shipment_id" value="{{ $s->id }}">
                                        <select name="postman_id" style="width:auto">
                                            @forelse ($postmen->get($s->destination_office_id, collect()) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@empty<option value="">Chưa có bưu tá</option>@endforelse
                                        </select>
                                        <button class="btn btn-sm btn-primary">Giao</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td>@include('partials.empty', ['icon' => 'check', 'title' => 'Không có bưu gửi chờ phát'])</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="title"><span class="chip chip-sm chip-violet"><x-icon name="truck" :size="15" /></span><div><h2>Chuyến xe chưa hoàn thành</h2><p>Lập chuyến mới ở cuối bảng</p></div></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã chuyến</th><th>Tuyến</th><th>Tài xế</th><th>Xe</th><th class="num">Túi</th><th>Giờ chạy</th><th>Trạng thái</th></tr></thead>
                <tbody>
                    @forelse ($trips as $trip)
                        <tr>
                            <td class="mono cell-main">{{ $trip->code }}</td>
                            <td>{{ $trip->from->name }} <x-icon name="arrow-right" :size="13" class="faint" /> {{ $trip->to->name }}</td>
                            <td>{{ $trip->driver->name }}</td>
                            <td>{{ $trip->vehicle_plate }}</td>
                            <td class="num">{{ $trip->bags_count }}</td>
                            <td>{{ $trip->scheduled_at->format('H:i d/m') }}</td>
                            <td><span class="badge {{ $trip->status === \App\Enums\TripStatus::InTransit ? 'badge-info' : 'badge-warning' }}">{{ $trip->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7">@include('partials.empty', ['icon' => 'truck', 'title' => 'Không có chuyến nào'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <form method="post" action="{{ route('admin.assignments.trip') }}" class="card-foot form-grid" style="grid-template-columns:2fr 1fr 1fr 1fr auto;align-items:end">
            @csrf
            <div class="field">
                <label>Tuyến</label>
                <select name="link_id">@foreach ($links as $l)<option value="{{ $l->id }}">{{ $l->from->name }} → {{ $l->to->name }} ({{ rtrim(rtrim(number_format($l->transit_hours, 1, ',', ''), '0'), ',') }} giờ)</option>@endforeach</select>
            </div>
            <div class="field"><label>Tài xế</label><select name="driver_id">@foreach ($drivers as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div class="field"><label>Biển số xe</label><input name="vehicle_plate" placeholder="29C-123.45" required></div>
            <div class="field"><label>Giờ xuất bến</label><input name="scheduled_at" type="datetime-local" value="{{ now()->addHour()->format('Y-m-d\TH:00') }}" required></div>
            <div><button class="btn btn-primary"><x-icon name="plus" :size="15" />Lập chuyến</button></div>
        </form>
    </div>
</div>
@endsection
