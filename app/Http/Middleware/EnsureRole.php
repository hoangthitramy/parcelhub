<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active && in_array($user->role, array_map(Role::from(...), $roles), true),
            403,
            'Bạn không có quyền thực hiện thao tác này.',
        );

        return $next($request);
    }
}
