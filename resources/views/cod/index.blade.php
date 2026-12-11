@extends('layouts.app')
@section('title', 'Đối soát thu hộ')

@php
    use App\Support\Money;
    $isAdmin = auth()->user()->role === \App\Enums\Role::Admin;
    $officeHeld = $postmen->sum('amount');
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Đối soát thu hộ</div>
        <h1>{{ $office->name }}</h1>
        <p>Bưu tá thu tiền của người nhận khi phát hàng, cuối ca nộp về bưu cục. Số tiền đếm được phải khớp với sổ mới xác nhận được.</p>
    </div>
    @if ($isAdmin)
        <form method="get" class="row">
            <select name="office" onchange="this.form.submit()" aria-label="Chọn bưu cục">
                @foreach ($offices as $o)
                    <option value="{{ $o->id }}" @selected($o->id === $office->id)>{{ $o->name }}@if (($heldByOffice[$o->id]->amount ?? 0) > 0) · {{ Money::vnd($heldByOffice[$o->id]->amount) }}@endif</option>
                @endforeach
            </select>
        </form>
    @endif
</div>

<div class="grid grid-3" style="margin-bottom:18px">
    <div class="card stat"><span class="chip chip-amber"><x-icon name="wallet" /></span><div><div class="stat-label">Bưu tá đang giữ tại bưu cục này</div><div class="stat-value">{{ Money::vnd($officeHeld) }}</div><div class="stat-note">{{ $postmen->sum('count') }} đơn chưa nộp</div></div></div>
    <div class="card stat"><span class="chip chip-green"><x-icon name="check" /></span><div><div class="stat-label">Đã nhận hôm nay</div><div class="stat-value">{{ Money::vnd($history->filter(fn ($r) => $r->created_at->isToday())->sum('amount')) }}</div><div class="stat-note">{{ $history->filter(fn ($r) => $r->created_at->isToday())->count() }} phiếu nộp</div></div></div>
    <div class="card stat"><span class="chip chip-blue"><x-icon name="network" /></span><div><div class="stat-label">Toàn mạng lưới chưa nộp</div><div class="stat-value">{{ Money::vnd($totalHeld) }}</div></div></div>
</div>

@if ($postmen->isEmpty())
    <div class="card">@include('partials.empty', ['icon' => 'users', 'title' => 'Bưu cục này không có bưu tá', 'text' => 'Trung tâm khai thác không phát hàng trực tiếp nên không có tiền thu hộ.'])</div>
@else
    <div class="split">
        <div class="stack">
            <div class="card">
                <div class="card-head"><div class="title"><x-icon name="users" /><h2>Bưu tá</h2></div></div>
                @foreach ($postmen as $row)
                    <a href="{{ route('cod.index', ['office' => $office->id, 'postman' => $row['postman']->id]) }}" class="task-card" style="padding:12px 20px;align-items:center;color:inherit;{{ $selected && $selected['postman']->is($row['postman']) ? 'background:var(--brand-50)' : '' }}">
                        <span class="avatar" style="background:var(--brand-50);color:var(--brand)">{{ collect(explode(' ', $row['postman']->name))->slice(-2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
                        <div>
                            <div class="cell-main">{{ $row['postman']->name }}</div>
                            <div class="cell-sub">@if ($row['count']){{ $row['count'] }} đơn · giữ từ {{ $row['oldest']->format('H:i d/m') }}@else Đã nộp đủ @endif</div>
                        </div>
                        <strong style="color:{{ $row['amount'] ? 'var(--amber)' : 'var(--green)' }}">{{ Money::vnd($row['amount']) }}</strong>
                    </a>
                @endforeach
            </div>

            @if ($selected)
                <div class="card">
                    <div class="card-head"><div><h2>Các khoản {{ $selected['postman']->name }} đang giữ</h2><p>Thu khi phát thành công, chưa nộp về bưu cục</p></div></div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Mã vận đơn</th><th>Người nhận</th><th>Thu lúc</th><th class="num">Số tiền</th></tr></thead>
                            <tbody>
                                @forelse ($items as $s)
                                    <tr>
                                        <td><a class="mono cell-main" href="{{ route('shipments.show', $s) }}">{{ $s->code }}</a></td>
                                        <td>{{ $s->receiver_name }}</td>
                                        <td class="muted">{{ $s->cod_collected_at->format('H:i d/m') }}</td>
                                        <td class="num"><strong>{{ Money::vnd($s->cod_amount) }}</strong></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4">@include('partials.empty', ['icon' => 'check', 'title' => 'Không còn khoản nào chưa nộp'])</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($items->isNotEmpty())
                        <div class="card-foot row-between"><span class="muted">Tổng phải nộp</span><strong style="font-size:16px">{{ Money::vnd($selected['amount']) }}</strong></div>
                    @endif
                </div>
            @endif
        </div>

        <div class="stack sticky">
            @if ($selected && $selected['amount'] > 0)
                <div class="card">
                    <div class="card-head"><div><h2>Nhận tiền nộp</h2><p>Đếm tiền mặt rồi nhập đúng số đếm được</p></div></div>
                    <form method="post" action="{{ route('cod.remit', $selected['postman']) }}" class="card-body stack-sm">
                        @csrf
                        <div class="field">
                            <label for="amount">Số tiền đã đếm (đ)</label>
                            <input id="amount" name="amount" type="number" min="0" step="1000" value="{{ old('amount') }}" placeholder="{{ $selected['amount'] }}" required>
                            <span class="hint">Sổ ghi {{ Money::vnd($selected['amount']) }} cho {{ $selected['count'] }} đơn.</span>
                        </div>
                        <div class="field">
                            <label for="note">Ghi chú</label>
                            <input id="note" name="note" placeholder="Không bắt buộc">
                        </div>
                        <button class="btn btn-primary btn-block"><x-icon name="check" :size="16" />Xác nhận đã nhận tiền</button>
                    </form>
                </div>
            @endif

            <div class="card">
                <div class="card-head"><div class="title"><x-icon name="clipboard" /><h2>Phiếu nộp gần đây</h2></div></div>
                @forelse ($history as $r)
                    <a href="{{ route('cod.receipt', $r) }}" class="task-card" style="grid-template-columns:1fr auto;padding:12px 20px;color:inherit">
                        <div>
                            <div class="row"><span class="mono cell-main">{{ $r->code }}</span></div>
                            <div class="cell-sub">{{ $r->postman->name }} · {{ $r->shipments_count }} đơn · {{ $r->created_at->format('H:i d/m') }}</div>
                        </div>
                        <strong>{{ Money::vnd($r->amount) }}</strong>
                    </a>
                @empty
                    @include('partials.empty', ['icon' => 'clipboard', 'title' => 'Chưa có phiếu nộp'])
                @endforelse
            </div>
        </div>
    </div>
@endif
@endsection
