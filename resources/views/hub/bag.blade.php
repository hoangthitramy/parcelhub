@extends('layouts.app')
@section('title', 'Túi '.$bag->code)

@section('content')
<div class="page-head">
    <div>
        <div class="row"><h1 class="mono">{{ $bag->code }}</h1><span class="badge {{ $bag->status === \App\Enums\BagStatus::Open ? 'badge-warning' : 'badge-info' }}">{{ $bag->status->label() }}</span></div>
        <p>{{ $bag->origin->name }} → {{ $bag->destination->name }} · {{ $bag->shipments->count() }} bưu gửi · {{ number_format($bag->shipments->sum('chargeable_weight_grams') / 1000, 1, ',', '.') }} kg</p>
    </div>
    <a class="btn" href="{{ route('hub.index') }}">Về trang khai thác</a>
</div>

<div class="split">
    <div class="card">
        <div class="card-head"><h2>Bưu gửi trong túi</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã vận đơn</th><th>Bưu cục phát</th><th class="num">Khối lượng</th><th></th></tr></thead>
                <tbody>
                    @forelse ($bag->shipments as $s)
                        <tr>
                            <td><a class="mono cell-main" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a></td>
                            <td>{{ $s->destination->name }}</td>
                            <td class="num">{{ number_format($s->weight_grams) }} g</td>
                            <td class="right">
                                @if ($bag->status === \App\Enums\BagStatus::Open)
                                    <form method="post" action="{{ route('hub.bags.remove', [$bag, $s->id]) }}">@csrf @method('delete')<button class="btn btn-sm">Lấy ra</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">@include('partials.empty', ['icon' => 'bag', 'title' => 'Túi đang trống', 'text' => 'Quét mã vận đơn ở khung bên phải để thêm.'])</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="stack">
        @if ($bag->status === \App\Enums\BagStatus::Open)
            <div class="card">
                <div class="card-head"><h2>Thêm bưu gửi</h2></div>
                <div class="card-body stack">
                    <form method="post" action="{{ route('hub.bags.add', $bag) }}" class="inline-form">
                        @csrf
                        <div class="input-icon" style="flex:1"><x-icon name="scan" :size="16" /><input name="code" placeholder="Quét mã vận đơn" required autofocus></div>
                        <button class="btn btn-primary">Thêm</button>
                    </form>
                    @if ($candidates->isNotEmpty())
                        <form method="post" action="{{ route('hub.bags.add', $bag) }}">
                            @csrf
                            @foreach ($candidates as $s)<input type="hidden" name="code[]" value="{{ $s->code }}">@endforeach
                            <button class="btn btn-block">Thêm tất cả {{ $candidates->count() }} bưu gửi cùng hướng</button>
                        </form>
                    @endif
                    <form method="post" action="{{ route('hub.bags.seal', $bag) }}">
                        @csrf
                        <button class="btn btn-primary btn-block" @disabled($bag->shipments->isEmpty())><x-icon name="shield" :size="16" />Niêm phong túi</button>
                    </form>
                </div>
            </div>
        @elseif ($bag->status === \App\Enums\BagStatus::Sealed)
            <div class="card">
                <div class="card-head"><div><h2>Bàn giao lên xe</h2><p>Chuyến xe chờ xuất bến cùng hướng.</p></div></div>
                <div class="card-body">
                    @if ($trips->isEmpty())
                        <p class="muted">Chưa có chuyến xe nào đi {{ $bag->destination->name }}. Quản trị viên cần lập chuyến.</p>
                    @else
                        <form method="post" action="{{ route('hub.bags.handover', $bag) }}" class="stack">
                            @csrf
                            <select name="trip_id">
                                @foreach ($trips as $trip)
                                    <option value="{{ $trip->id }}">{{ $trip->code }} · {{ $trip->vehicle_plate }} · {{ $trip->driver->name }} · {{ $trip->scheduled_at->format('H:i d/m') }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary btn-block">Bàn giao túi</button>
                        </form>
                    @endif
                </div>
            </div>
        @elseif ($bag->trip)
            <div class="card">
                <div class="card-head"><h2>Chuyến xe</h2></div>
                <div class="card-body">
                    <dl class="info">
                        <dt>Mã chuyến</dt><dd class="mono">{{ $bag->trip->code }}</dd>
                        <dt>Xe</dt><dd>{{ $bag->trip->vehicle_plate }}</dd>
                        <dt>Tài xế</dt><dd>{{ $bag->trip->driver->name }}</dd>
                    </dl>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
