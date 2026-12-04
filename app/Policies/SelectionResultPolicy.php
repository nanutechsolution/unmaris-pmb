<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SelectionResult;
use App\Models\User;

class SelectionResultPolicy
{
    public function manage(User $user, ?SelectionResult $result = null): bool
    {
        return $user->hasPermission(Permission::SelectionManage);
    }

    public function view(User $user, SelectionResult $result): bool
    {
        return $user->id === $result->application->user_id
            || $user->hasPermission(Permission::SelectionManage);
    }
}
