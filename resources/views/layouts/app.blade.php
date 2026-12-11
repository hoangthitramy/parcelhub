@php
    use App\Enums\Role;
    $user = auth()->user();
    $nav = match ($user->role) {
        Role::Customer => [
            ['shipments.index', 'Đơn hàng của tôi', 'list'],
            ['shipments.create', 'Tạo đơn hàng', 'plus'],
        ],
        Role::Receptionist => [
            ['shipments.index', 'Bưu gửi tại quầy', 'list'],
            ['shipments.create', 'Nhận gửi tại quầy', 'plus'],
        ],
        Role::Postman => [
            ['postman.index', 'Việc hôm nay', 'bike'],
            ['shipments.index', 'Tra cứu bưu gửi', 'search'],
        ],
        Role::HubStaff => [
            ['hub.index', 'Khai thác', 'warehouse'],
            ['cod.index', 'Thu hộ', 'wallet'],
            ['shipments.index', 'Tra cứu bưu gửi', 'search'],
        ],
        Role::Driver => [
            ['driver.index', 'Chuyến xe', 'truck'],
        ],
        Role::Admin => [
            ['admin.reports', 'Tổng quan', 'chart'],
            ['admin.assignments', 'Phân công', 'clipboard'],
            ['shipments.index', 'Bưu gửi', 'box'],
            ['cod.index', 'Thu hộ', 'wallet'],
            ['admin.network', 'Mạng lưới', 'network'],
            ['admin.users', 'Tài khoản', 'users'],
        ],
    };
    $initials = collect(explode(' ', $user->name))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->slice(-2)->implode('');
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · ParcelHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
</head>
<body>
<div class="app">
    <aside class="side">
        <a href="{{ route('dashboard') }}" class="side-brand"><span class="logo"><x-icon name="box" :size="18" /></span>ParcelHub</a>
        <div class="side-section">
            <div class="side-label">{{ $user->role->label() }}</div>
            @foreach ($nav as [$routeName, $label, $icon])
                <a href="{{ route($routeName) }}" @class(['nav', 'active' => request()->routeIs($routeName) || request()->routeIs(str_replace('.index', '.*', $routeName))])>
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
            <div class="side-label">Tiện ích</div>
            <a href="{{ route('home') }}#tinh-cuoc" class="nav"><x-icon name="calculator" />Tính cước</a>
            <a href="{{ route('track') }}" class="nav"><x-icon name="route" />Tra cứu hành trình</a>
        </div>
        @if ($user->office)
            <div class="side-office">Đang làm việc tại<strong>{{ $user->office->name }}</strong></div>
        @endif
        <div class="side-user" @if (! $user->office) style="margin-top:auto" @endif>
            <span class="avatar">{{ $initials }}</span>
            <div class="who"><strong>{{ $user->name }}</strong><span>{{ $user->email }}</span></div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button title="Đăng xuất"><x-icon name="logout" /></button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topline">
            <div class="crumbs">ParcelHub / <strong>@yield('title')</strong></div>
            <form class="quick-track" method="get" action="{{ route('shipments.index') }}">
                <x-icon name="search" :size="16" />
                <input name="q" placeholder="Tìm mã vận đơn, SĐT người nhận" value="{{ request('q') }}" aria-label="Tìm bưu gửi">
            </form>
        </header>
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
