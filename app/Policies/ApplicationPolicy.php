<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ApplicationsViewAny);
    }

    public function view(User $user, Application $application): bool
    {
        return $user->id === $application->user_id
            || $user->hasPermission(Permission::ApplicationsView);
    }

    public function update(User $user, Application $application): bool
    {
        return $user->id === $application->user_id && $application->isEditable();
    }

    public function submit(User $user, Application $application): bool
    {
        return $user->id === $application->user_id && $application->isEditable();
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $user->id === $application->user_id && ! $application->isFinal();
    }

    public function verify(User $user, Application $application): bool
    {
        return $user->hasPermission(Permission::ApplicationsVerify);
    }

    public function manageSelection(User $user, Application $application): bool
    {
        return $user->hasPermission(Permission::SelectionManage);
    }
}
