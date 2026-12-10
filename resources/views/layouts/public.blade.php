<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'ParcelHub') · Chuyển phát nhanh toàn quốc</title>
    <meta name="description" content="Tra cứu hành trình, tính cước và gửi hàng toàn quốc với ParcelHub.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
</head>
<body>
    <header class="site-top">
        <a href="{{ route('home') }}" class="brand"><span class="logo"><x-icon name="box" :size="18" /></span>ParcelHub</a>
        <nav>
            <a href="{{ route('home') }}#tra-cuu">Tra cứu</a>
            <a href="{{ route('home') }}#tinh-cuoc">Bảng giá</a>
            <a href="{{ route('home') }}#dich-vu">Dịch vụ</a>
        </nav>
        @auth
            <a class="btn btn-primary btn-sm" href="{{ route('dashboard') }}">Vào trang làm việc <x-icon name="arrow-right" :size="15" /></a>
        @else
            <div class="row">
                <a class="btn btn-ghost btn-sm" href="{{ route('login') }}">Đăng nhập</a>
                <a class="btn btn-primary btn-sm" href="{{ route('login') }}">Gửi hàng ngay</a>
            </div>
        @endauth
    </header>
    @yield('content')
    <footer class="footer">
        <div class="wrap row-between">
            <span>© {{ date('Y') }} ParcelHub · Hệ thống quản lý chuyển phát</span>
            <span>Hotline 1900 0000 · Hỗ trợ 7:00 – 21:00</span>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
