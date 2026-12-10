@extends('layouts.app')
@section('title', 'Mạng lưới')

@php
    use App\Support\NetworkMap;
    $short = fn ($o) => str_replace(['Trung tâm khai thác ', 'Bưu cục '], ['TT ', ''], $o->name);
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Mạng lưới</h1>
        <p>{{ $offices->count() }} điểm · {{ $links->count() }} tuyến một chiều. Tạm ngưng một tuyến thì các đơn tạo sau sẽ tự đi đường khác.</p>
    </div>
</div>

<div class="grid" style="grid-template-columns:400px minmax(0,1fr);align-items:start;margin-bottom:18px">
    <div class="card">
        <div class="card-head">
            <div><h2>Sơ đồ tuyến</h2><p>Số trên đường trục là giờ chạy xe</p></div>
        </div>
        <svg class="netmap" viewBox="-10 -10 {{ NetworkMap::WIDTH + 20 }} {{ NetworkMap::HEIGHT + 20 }}" role="img" aria-label="Sơ đồ mạng lưới bưu cục">
            @foreach ($map['edges'] as $e)
                <line @class(['link', 'trunk' => $e['trunk'], 'off' => ! $e['active']]) x1="{{ $e['a']['x'] }}" y1="{{ $e['a']['y'] }}" x2="{{ $e['b']['x'] }}" y2="{{ $e['b']['y'] }}" />
            @endforeach
            @foreach ($map['edges']->where('trunk', true) as $e)
                @php($mx = ($e['a']['x'] + $e['b']['x']) / 2)
                @php($my = ($e['a']['y'] + $e['b']['y']) / 2)
                <g>
                    <rect x="{{ $mx - 16 }}" y="{{ $my - 9 }}" width="32" height="18" rx="9" fill="#fff" stroke="#d5dde8" />
                    <text class="hours" x="{{ $mx }}" y="{{ $my + 4 }}" text-anchor="middle">{{ rtrim(rtrim(number_format($e['hours'], 1, ',', ''), '0'), ',') }}h</text>
                </g>
            @endforeach
            @foreach ($map['nodes'] as $n)
                @php($o = $n['office'])
                <g @class(['node', 'hub' => $o->isHub(), 'off' => ! $o->is_active])>
                    <circle cx="{{ $n['x'] }}" cy="{{ $n['y'] }}" r="{{ $o->isHub() ? 9 : 5.5 }}"><title>{{ $o->name }} ({{ $o->code }})</title></circle>
                    <text x="{{ $o->isHub() ? $n['x'] + 10 : ($n['anchor'] === 'end' ? $n['x'] - 9 : $n['x'] + 9) }}" y="{{ $o->isHub() ? $n['y'] - 12 : $n['y'] + 4 }}" text-anchor="{{ $n['anchor'] }}">{{ $o->isHub() ? $short($o) : $o->code }}</text>
                </g>
            @endforeach
        </svg>
        <div class="card-foot legend" style="flex-wrap:wrap">
            <span><i style="background:var(--violet);border-radius:50%"></i>Trung tâm khai thác</span>
            <span><i style="background:#fff;border:2px solid var(--brand);border-radius:50%"></i>Bưu cục</span>
            <span><i style="background:#f3b4b4"></i>Tuyến tạm ngưng</span>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Bưu cục và trung tâm khai thác</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Điểm</th><th>Tỉnh / thành</th><th class="num">Nhân sự</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    @foreach ($offices as $office)
                        <tr>
                            <td><div class="row" style="flex-wrap:nowrap"><span class="chip chip-sm {{ $office->isHub() ? 'chip-violet' : 'chip-blue' }}"><x-icon :name="$office->isHub() ? 'warehouse' : 'home'" :size="14" /></span><div><div class="cell-main">{{ $office->name }}</div><div class="cell-sub mono">{{ $office->code }}</div></div></div></td>
                            <td>{{ $office->province }}<div class="cell-sub">{{ $office->region->label() }}</div></td>
                            <td class="num">{{ $office->staff_count }}</td>
                            <td>@if ($office->is_active)<span class="badge badge-success">Hoạt động</span>@else<span class="badge badge-muted">Tạm ngưng</span>@endif</td>
                            <td class="right">
                                <form method="post" action="{{ route('admin.offices.toggle', $office) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $office->is_active ? 'Tạm ngưng' : 'Mở lại' }}</button></form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <details class="card-foot">
            <summary><x-icon name="plus" :size="14" /> Thêm bưu cục</summary>
            <form method="post" action="{{ route('admin.offices.store') }}" class="form-grid" style="margin-top:12px">
                @csrf
                <div class="field"><label>Mã</label><input name="code" required placeholder="VD: HN-DD"></div>
                <div class="field"><label>Tên</label><input name="name" required></div>
                <div class="field"><label>Loại</label><select name="type"><option value="post_office">Bưu cục</option><option value="hub">Trung tâm khai thác</option></select></div>
                <div class="field"><label>Tỉnh / thành</label><input name="province" required></div>
                <div class="field"><label>Miền</label><select name="region">@foreach ($regions as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select></div>
                <div class="field"><label>Địa chỉ</label><input name="address"></div>
                <div class="full"><button class="btn btn-primary">Thêm bưu cục</button></div>
            </form>
        </details>
    </div>
</div>

    <div class="card">
        <div class="card-head"><div><h2>Tuyến vận chuyển</h2><p>Mỗi chiều là một tuyến riêng, có thể tạm ngưng độc lập</p></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Từ</th><th>Đến</th><th class="num">Khoảng cách</th><th class="num">Thời gian</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    @foreach ($links as $link)
                        <tr>
                            <td>{{ $link->from->name }}</td>
                            <td><x-icon name="arrow-right" :size="13" class="faint" /> {{ $link->to->name }}</td>
                            <td class="num">{{ number_format($link->distance_km) }} km</td>
                            <td class="num">{{ rtrim(rtrim(number_format($link->transit_hours, 1, ',', ''), '0'), ',') }} giờ</td>
                            <td>@if ($link->is_active)<span class="badge badge-success">Hoạt động</span>@else<span class="badge badge-muted">Tạm ngưng</span>@endif</td>
                            <td class="right"><form method="post" action="{{ route('admin.links.toggle', $link) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $link->is_active ? 'Tạm ngưng' : 'Mở lại' }}</button></form></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <details class="card-foot">
            <summary><x-icon name="plus" :size="14" /> Thêm hoặc sửa tuyến</summary>
            <form method="post" action="{{ route('admin.links.store') }}" class="form-grid" style="margin-top:12px">
                @csrf
                <div class="field"><label>Từ</label><select name="from_office_id">@foreach ($offices as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                <div class="field"><label>Đến</label><select name="to_office_id">@foreach ($offices as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select></div>
                <div class="field"><label>Khoảng cách (km)</label><input name="distance_km" type="number" min="1" required></div>
                <div class="field"><label>Thời gian (giờ)</label><input name="transit_hours" type="number" min="0.5" step="0.5" required></div>
                <label class="row full small"><input type="checkbox" name="bidirectional" value="1" checked> Tạo cả chiều ngược lại</label>
                <div class="full"><button class="btn btn-primary">Lưu tuyến</button></div>
            </form>
        </details>
    </div>
@endsection
