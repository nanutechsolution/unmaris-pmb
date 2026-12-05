<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (! $user->is_active || $user->accountExpired()) {
                $reason = ! $user->is_active
                    ? 'Akun Anda dinonaktifkan. Hubungi panitia PMB.'
                    : 'Masa akses akun Anda telah berakhir. Hubungi panitia PMB.';

                Audit::log(
                    'auth.access_revoked',
                    $reason,
                    ['reason' => $user->is_active ? 'expired' : 'inactive'],
                    $user,
                );

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['email' => $reason]);
            }
        }

        return $next($request);
    }
}
