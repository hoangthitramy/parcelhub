<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Tài khoản demo hiển thị trên trang đăng nhập. */
    public const DEMO_ACCOUNTS = [
        'customer' => 'khachhang@parcelhub.test',
        'receptionist' => 'tiepnhan@parcelhub.test',
        'postman' => 'buuta@parcelhub.test',
        'hub_staff' => 'buucuc@parcelhub.test',
        'driver' => 'taixe@parcelhub.test',
        'admin' => 'admin@parcelhub.test',
    ];

    public function show(): View
    {
        return view('auth.login', ['demo' => config('app.demo_login') ? self::DEMO_ACCOUNTS : []]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Đăng nhập nhanh bằng tài khoản demo theo vai trò (chỉ bật khi APP_DEMO_LOGIN=true). */
    public function demo(Request $request, string $role): RedirectResponse
    {
        abort_unless(config('app.demo_login') && isset(self::DEMO_ACCOUNTS[$role]), 404);

        $user = User::where('email', self::DEMO_ACCOUNTS[$role])->where('is_active', true)->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function dashboard(Request $request): RedirectResponse
    {
        return redirect()->route(match ($request->user()->role) {
            Role::Customer, Role::Receptionist => 'shipments.index',
            Role::Postman => 'postman.index',
            Role::HubStaff => 'hub.index',
            Role::Driver => 'driver.index',
            Role::Admin => 'admin.reports',
        });
    }
}
