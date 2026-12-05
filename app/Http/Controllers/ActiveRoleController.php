<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ActiveRoleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $before = $user->activeRoleName();
        $requested = $validated['role'] ?: null;

        if (! $user->setActiveRole($requested)) {
            return back()->withErrors([
                'role' => 'Role yang dipilih tidak tersedia pada akun Anda.',
            ]);
        }

        Audit::log(
            'auth.role_switched',
            'Pengguna mengganti role aktif.',
            ['from' => $before, 'to' => $requested],
            $user,
            subjectType: $user::class,
            subjectId: $user->id,
            before: ['active_role' => $before],
            after: ['active_role' => $requested],
        );

        return back()->with('status', $requested
            ? 'Role aktif diganti menjadi '.$requested.'.'
            : 'Mode gabungan semua role diaktifkan.');
    }
}
