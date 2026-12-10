@extends('layouts.app')
@section('title', 'Tài khoản')

@section('content')
<div class="page-head">
    <div><h1>Tài khoản</h1><p>{{ $users->total() }} tài khoản</p></div>
    <form method="get" class="row">
        <select name="role" onchange="this.form.submit()">
            <option value="">Mọi vai trò</option>
            @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach
        </select>
    </form>
</div>

<div class="stack">
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Bưu cục</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td><div class="row" style="flex-wrap:nowrap"><span class="avatar" style="background:var(--brand-50);color:var(--brand)">{{ collect(explode(' ', $user->name))->slice(-2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span><div><div class="cell-main">{{ $user->name }}</div><div class="cell-sub">{{ $user->phone }}</div></div></div></td>
                            <td>{{ $user->email }}</td>
                            <td><span class="tag">{{ $user->role->label() }}</span></td>
                            <td>{{ $user->office?->name ?? '—' }}</td>
                            <td>@if ($user->is_active)<span class="badge badge-success">Hoạt động</span>@else<span class="badge badge-muted">Đã khóa</span>@endif</td>
                            <td class="right">
                                @unless ($user->is(auth()->user()))
                                    <form method="post" action="{{ route('admin.users.toggle', $user) }}">@csrf<button class="btn btn-sm btn-ghost">{{ $user->is_active ? 'Khóa' : 'Mở khóa' }}</button></form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $users])
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Tạo tài khoản</h2><p>Nhân viên tiếp nhận, bưu tá và nhân viên bưu cục phải gắn với một bưu cục.</p></div></div>
        <form method="post" action="{{ route('admin.users.store') }}" class="card-body form-grid">
            @csrf
            <div class="field"><label>Họ tên</label><input name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label>Email</label><input name="email" type="email" value="{{ old('email') }}" required></div>
            <div class="field"><label>Số điện thoại</label><input name="phone" value="{{ old('phone') }}"></div>
            <div class="field"><label>Mật khẩu</label><input name="password" type="password" minlength="8" required></div>
            <div class="field"><label>Vai trò</label><select name="role">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
            <div class="field"><label>Bưu cục</label><select name="office_id"><option value="">—</option>@foreach ($offices as $o)<option value="{{ $o->id }}" @selected(old('office_id') == $o->id)>{{ $o->name }}</option>@endforeach</select></div>
            <div class="full"><button class="btn btn-primary">Tạo tài khoản</button></div>
        </form>
    </div>
</div>
@endsection
