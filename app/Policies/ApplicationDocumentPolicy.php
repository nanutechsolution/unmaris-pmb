<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ApplicationDocument;
use App\Models\User;

class ApplicationDocumentPolicy
{
    public function view(User $user, ApplicationDocument $document): bool
    {
        return $user->id === $document->application->user_id
            || $user->hasPermission(Permission::DocumentsVerify);
    }

    public function verify(User $user, ApplicationDocument $document): bool
    {
        return $user->hasPermission(Permission::DocumentsVerify);
    }
}
