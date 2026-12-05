<?php

namespace App\Policies;

use App\Enums\AssignmentTaskType;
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
        if ($user->id === $application->user_id) {
            return true;
        }

        return $user->hasPermission(Permission::ApplicationsView)
            && $user->canAccessApplication($application);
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
        return $user->hasPermission(Permission::ApplicationsVerify)
            && $user->canPerformTask($application, AssignmentTaskType::ApplicationVerification);
    }

    public function manageSelection(User $user, Application $application): bool
    {
        return $user->hasPermission(Permission::SelectionManage)
            && $user->canPerformTask($application, AssignmentTaskType::Selection);
    }
}
