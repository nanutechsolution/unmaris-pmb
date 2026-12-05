<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Usage: middleware('permission:users.view') or
     *        middleware('permission:users.view,users.update').
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        foreach ($permissions as $name) {
            $permission = Permission::tryFrom($name);

            if ($permission && $user->hasPermission($permission)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki izin untuk halaman ini.');
    }
}
