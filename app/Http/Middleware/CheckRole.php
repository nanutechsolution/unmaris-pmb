<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Usage: middleware('role:admin,akademik')
     *
     * The legacy single-role column and Spatie role names are both accepted
     * during the transition, so existing routes keep working while new roles
     * can be used directly.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active || $user->accountExpired()) {
            Auth::logout();
            abort(403, 'Akun Anda tidak aktif atau masa aksesnya telah berakhir.');
        }

        $allowed = array_map(fn (string $role) => Role::tryFrom($role), $roles);
        $allowed = array_filter($allowed);

        if (in_array($user->role, $allowed, true)) {
            return $next($request);
        }

        // New accounts use Spatie roles; support them here as well.
        if ($user->roles()->whereIn('name', $roles)->exists()) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}
