@extends('layouts.app')
@php($isCustomer = auth()->user()->role === \App\Enums\Role::Customer)
@section('title', $isCustomer ? 'Đơn hàng của tôi' : 'Bưu gửi')

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $isCustomer ? 'Đơn hàng của tôi' : (auth()->user()->role === \App\Enums\Role::Receptionist ? 'Bưu gửi tại quầy' : 'Bưu gửi') }}</h1>
        <p>{{ number_format($counts->sum(), 0, ',', '.') }} bưu gửi · {{ $counts->get('out_for_delivery', 0) }} đang trên đường phát</p>
    </div>
    @if (auth()->user()->hasRole(\App\Enums\Role::Customer, \App\Enums\Role::Receptionist, \App\Enums\Role::Admin))
        <a class="btn btn-primary" href="{{ route('shipments.create') }}"><x-icon name="plus" :size="16" />Tạo bưu gửi</a>
    @endif
</div>

<div class="grid grid-4" style="margin-bottom:18px">
    @foreach ([['moving', 'truck', 'blue'], ['delivering', 'bike', 'orange'], ['done', 'package-check', 'green'], ['waiting', 'clock', 'amber']] as [$key, $icon, $tone])
        <a class="card stat" href="?group={{ $key }}" style="color:inherit">
            <span class="chip chip-{{ $tone }}"><x-icon :name="$icon" /></span>
            <div>
                <div class="stat-label">{{ $groups[$key][0] }}</div>
                <div class="stat-value">{{ collect($groups[$key][1])->sum(fn ($s) => $counts->get($s, 0)) }}</div>
            </div>
        </a>
    @endforeach
</div>

<div class="card">
    <div class="card-head" style="flex-wrap:wrap">
        <nav class="tabs">
            <a href="{{ route('shipments.index', request()->only('q')) }}" @class(['active' => ! request('group')])>Tất cả</a>
            @foreach ($groups as $key => [$label])
                <a href="{{ route('shipments.index', ['group' => $key] + request()->only('q')) }}" @class(['active' => request('group') === $key])>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="get" class="row">
            @if (request('group'))<input type="hidden" name="group" value="{{ request('group') }}">@endif
            <div class="input-icon"><x-icon name="search" :size="16" /><input name="q" value="{{ request('q') }}" placeholder="Mã, tên hoặc SĐT người nhận" style="width:260px;height:36px"></div>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Mã vận đơn</th><th>Người nhận</th><th>Tuyến</th><th>Trạng thái</th><th class="num">Thu hộ</th><th class="num">Cước</th><th>Giao</th></tr>
            </thead>
            <tbody>
                @forelse ($shipments as $s)
                    <tr>
                        <td><a class="mono cell-main" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a><div class="cell-sub">{{ $s->created_at->format('d/m/Y H:i') }} · {{ $s->service->label() }}</div></td>
                        <td><div class="cell-main" style="font-weight:500">{{ $s->receiver_name }}</div><div class="cell-sub">{{ $s->receiver_phone }}</div></td>
                        <td>{{ str_replace('Bưu cục ', '', $s->origin->name) }} <x-icon name="arrow-right" :size="13" class="faint" /> {{ str_replace('Bưu cục ', '', $s->destination->name) }}<div class="cell-sub">{{ $s->origin->province }} → {{ $s->destination->province }}</div></td>
                        <td>
                            @include('partials.status', ['status' => $s->status])
                            @if ($s->is_return)<span class="badge badge-warning">Hoàn</span>@endif
                        </td>
                        <td class="num">{{ $s->cod_amount ? \App\Support\Money::vnd($s->cod_amount) : '—' }}</td>
                        <td class="num">{{ \App\Support\Money::vnd($s->total_fee) }}</td>
                        <td class="nowrap">
                            @if ($s->delivered_at)
                                {{ $s->delivered_at->format('d/m H:i') }}
                                <div class="cell-sub">{{ $s->delivered_at->lte($s->predicted_delivery_at) ? 'Đúng hẹn' : 'Trễ '.$s->predicted_delivery_at->diffForHumans($s->delivered_at, true) }}</div>
                            @elseif ($s->status->isFinal())
                                —
                            @else
                                {{ $s->predicted_delivery_at->format('d/m H:i') }}<div class="cell-sub">dự kiến</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">@include('partials.empty', ['title' => 'Không có bưu gửi nào', 'text' => request('q') ? 'Thử tìm với từ khóa khác.' : null])</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $shipments])
</div>
@endsection
