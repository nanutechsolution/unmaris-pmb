<?php

namespace App\Policies;

use App\Enums\AssignmentTaskType;
use App\Enums\Permission;
use App\Models\SelectionResult;
use App\Models\User;

class SelectionResultPolicy
{
    public function manage(User $user, ?SelectionResult $result = null): bool
    {
        if (! $user->hasPermission(Permission::SelectionManage)) {
            return false;
        }

        if ($result?->application) {
            return $user->canPerformTask($result->application, AssignmentTaskType::Selection);
        }

        return true;
    }

    public function view(User $user, SelectionResult $result): bool
    {
        $application = $result->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        return $user->canAccessApplication($application)
            && ($user->hasPermission(Permission::SelectionView)
                || $user->hasPermission(Permission::SelectionManage));
    }
}
