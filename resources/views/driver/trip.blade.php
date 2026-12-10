@extends('layouts.app')
@section('title', 'Chuyến '.$trip->code)

@php
    $eta = $trip->expectedArrival();
    $shipments = $trip->bags->sum('shipments_count');
    $delay = $trip->incidents->sum('delay_minutes');
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="row"><h1 class="mono">{{ $trip->code }}</h1><span class="badge {{ match ($trip->status) { \App\Enums\TripStatus::InTransit => 'badge-info', \App\Enums\TripStatus::Arrived => 'badge-success', default => 'badge-warning' } }}">{{ $trip->status->label() }}</span></div>
        <p>Xe {{ $trip->vehicle_plate }} · {{ $trip->driver->name }}</p>
    </div>
    <div class="row">
        <a class="btn" href="{{ route('driver.index') }}">Danh sách chuyến</a>
        @if ($trip->status === \App\Enums\TripStatus::Scheduled)
            <form method="post" action="{{ route('driver.trips.depart', $trip) }}">@csrf<button class="btn btn-primary" @disabled($trip->bags->isEmpty())><x-icon name="truck" :size="16" />Xuất bến</button></form>
        @elseif ($trip->status === \App\Enums\TripStatus::InTransit)
            <form method="post" action="{{ route('driver.trips.arrive', $trip) }}">@csrf<button class="btn btn-success"><x-icon name="check" :size="16" />Xác nhận đến nơi</button></form>
        @endif
    </div>
</div>

<div class="card" style="margin-bottom:18px">
    <div class="card-body">
        <div class="grid" style="grid-template-columns:1fr auto 1fr;align-items:center;gap:24px">
            <div>
                <div class="small faint">Điểm đi</div>
                <div style="font-size:18px;font-weight:700">{{ $trip->from->name }}</div>
                <div class="muted">{{ $trip->departed_at ? 'Xuất bến '.$trip->departed_at->format('H:i, d/m') : 'Lịch '.$trip->scheduled_at->format('H:i, d/m') }}</div>
            </div>
            <div style="text-align:center;color:var(--brand)">
                <x-icon name="truck" :size="28" />
                <div class="small faint">@if ($link){{ $link->distance_km }} km · {{ rtrim(rtrim(number_format($link->transit_hours, 1, ',', ''), '0'), ',') }} giờ @endif</div>
            </div>
            <div class="right">
                <div class="small faint">Điểm đến</div>
                <div style="font-size:18px;font-weight:700">{{ $trip->to->name }}</div>
                <div class="muted">{{ $trip->arrived_at ? 'Đã đến '.$trip->arrived_at->format('H:i, d/m') : ($eta ? 'Dự kiến '.$eta->format('H:i, d/m') : '') }}</div>
            </div>
        </div>
    </div>
    <div class="card-foot grid grid-3" style="gap:12px">
        <div class="row"><span class="chip chip-sm chip-violet"><x-icon name="bag" :size="15" /></span><div><div class="small faint">Túi hàng</div><strong>{{ $trip->bags->count() }} túi · {{ $shipments }} bưu gửi</strong></div></div>
        <div class="row"><span class="chip chip-sm chip-amber"><x-icon name="alert" :size="15" /></span><div><div class="small faint">Sự cố</div><strong>{{ $trip->incidents->count() }} lần · trễ {{ $delay }} phút</strong></div></div>
        <div class="row"><span class="chip chip-sm chip-blue"><x-icon name="clock" :size="15" /></span><div><div class="small faint">Thời gian chạy</div><strong>@if ($trip->departed_at){{ $trip->departed_at->diffForHumans($trip->arrived_at ?? now(), true) }}@else Chưa xuất bến @endif</strong></div></div>
    </div>
</div>

<div class="split">
    <div class="stack">
        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="bag" /><h2>Túi hàng trên xe</h2></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Mã túi</th><th>Từ</th><th class="num">Bưu gửi</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                        @forelse ($trip->bags as $bag)
                            <tr><td class="mono cell-main">{{ $bag->code }}</td><td class="muted">{{ $bag->origin?->name ?? $trip->from->name }}</td><td class="num">{{ $bag->shipments_count }}</td><td><span class="badge badge-violet">{{ $bag->status->label() }}</span></td></tr>
                        @empty
                            <tr><td colspan="4">@include('partials.empty', ['icon' => 'bag', 'title' => 'Chưa có túi nào lên xe', 'text' => 'Bưu cục bàn giao túi xong mới xuất bến được.'])</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div class="title"><x-icon name="alert" /><h2>Sự cố đã báo</h2></div></div>
            @if ($trip->incidents->isEmpty())
                @include('partials.empty', ['icon' => 'check', 'title' => 'Chuyến đi suôn sẻ, chưa có sự cố'])
            @else
                <div class="card-body">
                    <ol class="timeline">
                        @foreach ($trip->incidents->sortByDesc('created_at') as $incident)
                            <li class="tl-warn">
                                <span class="tl-icon"><x-icon name="alert" :size="13" /></span>
                                <div class="tl-text">{{ $incident->typeLabel() }} · trễ {{ $incident->delay_minutes }} phút</div>
                                <div class="tl-meta">{{ $incident->created_at->format('H:i · d/m/Y') }} · {{ $incident->description }}</div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </div>

    @if ($trip->status !== \App\Enums\TripStatus::Arrived)
        <div class="card sticky">
            <div class="card-head"><div><h2>Báo sự cố</h2><p>Giờ giao dự kiến của {{ $shipments }} bưu gửi trên xe sẽ lùi theo.</p></div></div>
            <form method="post" action="{{ route('driver.trips.incident', $trip) }}" class="card-body stack-sm">
                @csrf
                <div class="field">
                    <label for="type">Loại sự cố</label>
                    <select id="type" name="type">@foreach ($incidentTypes as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                </div>
                <div class="field">
                    <label for="delay">Dự kiến trễ (phút)</label>
                    <input id="delay" name="delay_minutes" type="number" min="0" max="1440" step="5" value="30" required>
                </div>
                <div class="field">
                    <label for="description">Mô tả</label>
                    <textarea id="description" name="description" rows="3" placeholder="Ví dụ: kẹt xe trên cao tốc đoạn Km 120" required></textarea>
                </div>
                <button class="btn btn-danger btn-block"><x-icon name="alert" :size="16" />Gửi báo cáo sự cố</button>
            </form>
        </div>
    @endif
</div>
@endsection
