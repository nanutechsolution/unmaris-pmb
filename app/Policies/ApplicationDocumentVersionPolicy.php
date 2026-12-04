<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ApplicationDocumentVersion;
use App\Models\User;

class ApplicationDocumentVersionPolicy
{
    public function view(User $user, ApplicationDocumentVersion $version): bool
    {
        return $user->id === $version->application->user_id
            || $user->hasPermission(Permission::DocumentsVerify);
    }
}
