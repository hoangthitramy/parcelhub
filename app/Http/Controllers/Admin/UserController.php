<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Office;
use App\Models\User;
use App\Services\PendingWork;
use App\Support\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Khóa / mở khóa, tạo tài khoản nhân viên. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.users', [
            'users' => User::with('office')
                ->when($request->query('role'), fn ($q, $role) => $q->where('role', $role))
                ->orderBy('role')->orderBy('name')->paginate(20)->withQueryString(),
            'roles' => Role::cases(),
            'offices' => Office::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        User::create($data + ['password' => $request->validate(['password' => ['required', Password::min(8)]])['password']]);

        return back()->with('success', 'Đã tạo tài khoản '.$data['email'].'.');
    }

    public function update(Request $request, User $user, PendingWork $pending): RedirectResponse
    {
        $data = $this->validated($request, $user);

        // Đổi vai trò hoặc bưu cục giữa chừng sẽ làm việc đang giao bị treo.
        if ($data['role'] !== $user->role->value || (int) ($data['office_id'] ?? 0) !== (int) $user->office_id) {
            $this->ensureNothingPending($user, $pending, 'chuyển vai trò / bưu cục');
        }

        $user->update($data);

        return back()->with('success', 'Đã cập nhật tài khoản '.$user->email.'.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Không thể khóa chính tài khoản đang đăng nhập.');
        if ($user->is_active) {
            $this->ensureNothingPending($user, app(PendingWork::class), 'khóa');
        }
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', ($user->is_active ? 'Đã mở khóa ' : 'Đã khóa ').$user->email.'.');
    }

    private function ensureNothingPending(User $user, PendingWork $pending, string $action): void
    {
        $reasons = $pending->ofUser($user);
        if ($reasons !== []) {
            throw new DomainException("Chưa thể {$action} {$user->name}: ".implode('; ', $reasons).'. Hãy phân công lại hoặc hoàn tất trước.');
        }
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'regex:/^0\d{9,10}$/'],
            'role' => ['required', Rule::enum(Role::class)],
            'office_id' => ['nullable', 'integer', 'exists:offices,id'],
        ]);

        $role = Role::from($data['role']);
        if ($role->needsOffice() && empty($data['office_id'])) {
            $request->validate(['office_id' => ['required']], ['office_id.required' => 'Vai trò này cần gắn với một bưu cục.']);
        }
        if (! $role->needsOffice()) {
            $data['office_id'] = null;
        }

        return $data;
    }
}
