<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập · ParcelHub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
</head>
<body>
<div class="auth">
    <div class="auth-art">
        <a href="{{ route('home') }}" class="side-brand" style="padding:0"><span class="logo"><x-icon name="box" :size="18" /></span>ParcelHub</a>
        <div>
            <h2>Một hệ thống cho cả quầy gửi, bưu cục, xe tải và bưu tá.</h2>
            <ul>
                <li><x-icon name="check" />Tạo đơn là có ngay cước và tuyến đi</li>
                <li><x-icon name="check" />Chia chọn, đóng túi theo đúng hướng</li>
                <li><x-icon name="check" />Theo dõi chuyến xe và sự cố trên đường</li>
                <li><x-icon name="check" />Báo cáo đúng hẹn, doanh thu theo ngày</li>
            </ul>
        </div>
        <div class="small">Hotline nội bộ 1900 0000</div>
    </div>
    <div class="auth-form">
        <div class="panel stack">
            <div>
                <h1>Đăng nhập</h1>
                <p class="muted" style="margin-top:6px">Dùng tài khoản được cấp để vào trang làm việc.</p>
            </div>
            @include('partials.flash')
            <form method="post" action="{{ route('login') }}" class="stack-sm">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Mật khẩu</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <label class="row small muted"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>
                <button class="btn btn-primary btn-lg btn-block">Đăng nhập</button>
            </form>

            @if ($demo)
                @php($icons = ['customer' => ['users', 'blue'], 'receptionist' => ['clipboard', 'orange'], 'postman' => ['bike', 'green'], 'hub_staff' => ['warehouse', 'violet'], 'driver' => ['truck', 'amber'], 'admin' => ['chart', 'red']])
                <div>
                    <div class="row-between" style="margin-bottom:10px"><strong class="small">Vào nhanh bằng tài khoản mẫu</strong><span class="small faint">mật khẩu: password</span></div>
                    <div class="demo-grid">
                        @foreach ($demo as $role => $email)
                            <form method="post" action="{{ route('demo-login', $role) }}">
                                @csrf
                                <button>
                                    <span class="chip chip-sm chip-{{ $icons[$role][1] }}"><x-icon :name="$icons[$role][0]" :size="15" /></span>
                                    <span><strong>{{ \App\Enums\Role::from($role)->label() }}</strong><small>{{ $email }}</small></span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
