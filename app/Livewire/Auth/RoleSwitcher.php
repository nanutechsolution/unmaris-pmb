<?php

namespace App\Livewire\Auth;

use App\Support\Audit;
use Livewire\Component;

class RoleSwitcher extends Component
{
    public string $role = '';

    public function mount(): void
    {
        $this->role = auth()->user()?->activeRoleName() ?? '';
    }

    public function switchTo(string $role): void
    {
        $user = auth()->user();

        if (! $user) {
            return;
        }

        $before = $user->activeRoleName();
        $requested = $role !== '' ? $role : null;

        if (! $user->setActiveRole($requested)) {
            $this->role = $before ?? '';
            $this->addError('role', 'Role tersebut tidak tersedia pada akun Anda.');

            return;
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

        $this->redirect(request()->header('Referer') ?: route('admin.dashboard'), navigate: false);
    }

    public function render()
    {
        $user = auth()->user();
        $roles = $user?->availableRoles() ?? collect();

        return view('livewire.auth.role-switcher', [
            'roles' => $roles,
            'activeRole' => $user?->activeRole(),
            'legacyRole' => $user?->role,
        ]);
    }
}
