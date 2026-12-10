@extends('layouts.app')
@section('title', 'Khai thác')

@php
    $waiting = $sorting->flatten()->count();
    $openBags = $bags->filter(fn ($b) => $b->status === \App\Enums\BagStatus::Open)->count();
    $inbound = $arrivedBags->filter(fn ($b) => $b->status === \App\Enums\BagStatus::Arrived);
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ $office->isHub() ? 'Trung tâm khai thác' : 'Bưu cục' }} · {{ $office->code }}</div>
        <h1>{{ $office->name }}</h1>
        <p>Nhập hàng đến, chia chọn theo hướng đi, đóng túi và bàn giao lên xe.</p>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:18px">
    <div class="card stat"><span class="chip chip-blue"><x-icon name="truck" /></span><div><div class="stat-label">Túi đến chờ nhập</div><div class="stat-value">{{ $inbound->count() }}</div><div class="stat-note">{{ $inbound->sum('shipments_count') }} bưu gửi</div></div></div>
    <div class="card stat"><span class="chip chip-amber"><x-icon name="bike" /></span><div><div class="stat-label">Thu gom chờ nhập</div><div class="stat-value">{{ $awaitingInbound->count() }}</div></div></div>
    <div class="card stat"><span class="chip chip-violet"><x-icon name="scan" /></span><div><div class="stat-label">Chờ chia chọn</div><div class="stat-value">{{ $waiting }}</div><div class="stat-note">{{ $sorting->count() }} hướng</div></div></div>
    <div class="card stat"><span class="chip chip-green"><x-icon name="bag" /></span><div><div class="stat-label">Túi đi</div><div class="stat-value">{{ $bags->count() }}</div><div class="stat-note">{{ $openBags }} túi đang mở</div></div></div>
</div>

<div class="stack">
    <div class="grid grid-2" style="align-items:start">
        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="scan" /><div><h2>Nhập hàng thu gom</h2><p>Quét hoặc gõ mã bưu gửi bưu tá mang về.</p></div></div></div>
            <div class="card-body stack-sm">
                <form method="post" action="{{ route('hub.receive') }}" class="inline-form">
                    @csrf
                    <div class="input-icon" style="flex:1"><x-icon name="scan" :size="16" /><input name="code" placeholder="Mã vận đơn" required autofocus></div>
                    <button class="btn btn-primary">Nhập kho</button>
                </form>
                @if ($awaitingInbound->isNotEmpty())
                    <div class="small muted">Bưu tá đã lấy, chờ nhập:</div>
                    <div class="row">@foreach ($awaitingInbound as $s)<code>{{ $s->code }}</code>@endforeach</div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="truck" /><div><h2>Túi đến</h2><p>Túi từ các chuyến xe về {{ $office->isHub() ? 'trung tâm' : 'bưu cục' }} này.</p></div></div></div>
            @forelse ($arrivedBags as $bag)
                <div class="task-card" style="padding:12px 20px;align-items:center">
                    <span class="chip chip-sm {{ $bag->status === \App\Enums\BagStatus::Arrived ? 'chip-blue' : 'chip-violet' }}"><x-icon name="bag" :size="15" /></span>
                    <div>
                        <div class="row"><span class="mono cell-main">{{ $bag->code }}</span><span class="badge {{ $bag->status === \App\Enums\BagStatus::Arrived ? 'badge-info' : 'badge-violet' }}">{{ $bag->status->label() }}</span></div>
                        <div class="cell-sub">Từ {{ $bag->origin->name }} · {{ $bag->shipments_count }} bưu gửi</div>
                    </div>
                    @if ($bag->status === \App\Enums\BagStatus::Arrived)
                        <form method="post" action="{{ route('hub.bags.receive', $bag) }}">@csrf<button class="btn btn-primary btn-sm">Nhập túi</button></form>
                    @endif
                </div>
            @empty
                @include('partials.empty', ['icon' => 'truck', 'title' => 'Không có túi nào đang đến'])
            @endforelse
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="title"><x-icon name="route" /><div><h2>Chia chọn</h2><p>Hàng đang nằm tại đây, nhóm theo điểm đến kế tiếp trên tuyến đã tính lúc tạo đơn.</p></div></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Hướng đi</th><th class="num">Bưu gửi</th><th class="num">Khối lượng</th><th>Mã vận đơn</th><th></th></tr></thead>
                <tbody>
                    @forelse ($sorting as $hop => $group)
                        <tr>
                            <td>
                                @if ($hop === 'deliver')
                                    <div class="row"><span class="chip chip-sm chip-green"><x-icon name="bike" :size="14" /></span><div><div class="cell-main">Phát tại đây</div><div class="cell-sub">Chờ phân công bưu tá</div></div></div>
                                @else
                                    <div class="row"><span class="chip chip-sm {{ ($nextHops[$hop] ?? null)?->isHub() ? 'chip-violet' : 'chip-blue' }}"><x-icon name="arrow-right" :size="14" /></span><div><div class="cell-main">{{ $nextHops[$hop]->name ?? '#'.$hop }}</div><div class="cell-sub">{{ $nextHops[$hop]->province ?? '' }}</div></div></div>
                                @endif
                            </td>
                            <td class="num"><strong>{{ $group->count() }}</strong></td>
                            <td class="num">{{ number_format($group->sum('chargeable_weight_grams') / 1000, 1, ',', '.') }} kg</td>
                            <td class="small" style="max-width:420px">@foreach ($group->take(5) as $s)<code>{{ $s->code }}</code> @endforeach @if ($group->count() > 5)<span class="faint">+{{ $group->count() - 5 }}</span>@endif</td>
                            <td class="right">
                                @if ($hop !== 'deliver')
                                    <form method="post" action="{{ route('hub.bags.open') }}">
                                        @csrf
                                        <input type="hidden" name="destination_office_id" value="{{ $hop }}">
                                        <button class="btn btn-sm"><x-icon name="plus" :size="14" />Mở túi</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">@include('partials.empty', ['icon' => 'scan', 'title' => 'Không có hàng chờ chia chọn', 'text' => 'Nhập túi đến hoặc hàng thu gom để bắt đầu.'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="title"><x-icon name="bag" /><div><h2>Túi đi</h2><p>Túi đang đóng hoặc đã niêm phong, chờ lên xe.</p></div></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã túi</th><th>Đi đến</th><th class="num">Bưu gửi</th><th>Trạng thái</th><th>Chuyến xe</th><th></th></tr></thead>
                <tbody>
                    @forelse ($bags as $bag)
                        <tr>
                            <td class="mono cell-main">{{ $bag->code }}</td>
                            <td>{{ $bag->destination->name }}</td>
                            <td class="num">{{ $bag->shipments_count }}</td>
                            <td><span class="badge {{ $bag->status === \App\Enums\BagStatus::Open ? 'badge-warning' : 'badge-info' }}">{{ $bag->status->label() }}</span></td>
                            <td>@if ($bag->trip)<span class="mono">{{ $bag->trip->code }}</span>@else<span class="faint">Chưa có</span>@endif</td>
                            <td class="right"><a class="btn btn-sm" href="{{ route('hub.bags.show', $bag) }}">{{ $bag->status === \App\Enums\BagStatus::Open ? 'Đóng túi' : 'Xem' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">@include('partials.empty', ['icon' => 'bag', 'title' => 'Chưa có túi đi'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
