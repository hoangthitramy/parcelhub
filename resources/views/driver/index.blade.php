@extends('layouts.app')
@section('title', 'Chuyến xe')

@section('content')
<div class="page-head">
    <div><h1>Chuyến xe của tôi</h1><p>{{ $active->count() }} chuyến đang chạy hoặc chờ xuất bến · {{ $history->count() }} chuyến gần đây</p></div>
</div>

<div class="grid grid-2" style="margin-bottom:18px">
    @forelse ($active as $trip)
        @php($eta = $trip->expectedArrival())
        <a class="card" href="{{ route('driver.trips.show', $trip) }}" style="color:inherit;display:block">
            <div class="card-body">
                <div class="row-between">
                    <div class="row"><span class="chip chip-{{ $trip->status === \App\Enums\TripStatus::InTransit ? 'blue' : 'amber' }}"><x-icon name="truck" /></span><div><div class="mono cell-main">{{ $trip->code }}</div><div class="cell-sub">Xe {{ $trip->vehicle_plate }}</div></div></div>
                    <span class="badge {{ $trip->status === \App\Enums\TripStatus::InTransit ? 'badge-info' : 'badge-warning' }}">{{ $trip->status->label() }}</span>
                </div>
                <div class="route-compact" style="margin-top:18px">
                    <div class="leg"><span class="pin" style="background:var(--brand)"></span><div><strong>{{ $trip->from->name }}</strong><div class="small faint">{{ $trip->departed_at ? 'Xuất bến '.$trip->departed_at->format('H:i d/m') : 'Lịch xuất bến '.$trip->scheduled_at->format('H:i d/m') }}</div></div></div>
                    <div class="leg"><span class="pin"></span><div><strong>{{ $trip->to->name }}</strong><div class="small faint">@if ($eta)Dự kiến đến {{ $eta->format('H:i d/m') }}@endif</div></div></div>
                </div>
            </div>
            <div class="card-foot row-between small"><span class="muted">{{ $trip->bags_count }} túi hàng</span><span style="color:var(--brand);font-weight:600">Mở chuyến <x-icon name="arrow-right" :size="14" /></span></div>
        </a>
    @empty
        <div class="card" style="grid-column:1/-1">@include('partials.empty', ['icon' => 'truck', 'title' => 'Không có chuyến nào', 'text' => 'Chuyến mới do quản trị viên lập sẽ hiện ở đây.'])</div>
    @endforelse
</div>

<div class="card">
    <div class="card-head"><h2>Đã hoàn thành gần đây</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Mã chuyến</th><th>Tuyến</th><th>Xuất bến</th><th>Đến nơi</th><th></th></tr></thead>
            <tbody>
                @forelse ($history as $trip)
                    <tr>
                        <td class="mono cell-main">{{ $trip->code }}</td>
                        <td>{{ $trip->from->name }} <x-icon name="arrow-right" :size="13" class="faint" /> {{ $trip->to->name }}</td>
                        <td class="muted">{{ $trip->departed_at?->format('H:i d/m') }}</td>
                        <td class="muted">{{ $trip->arrived_at->format('H:i d/m') }}</td>
                        <td class="right"><a href="{{ route('driver.trips.show', $trip) }}">Chi tiết</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">@include('partials.empty', ['icon' => 'truck', 'title' => 'Chưa có chuyến nào hoàn thành'])</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
