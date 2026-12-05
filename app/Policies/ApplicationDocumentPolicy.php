<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\DocumentStatus;
use App\Enums\Permission;
use App\Models\ApplicationDocument;
use App\Models\User;

class ApplicationDocumentPolicy
{
    public function view(User $user, ApplicationDocument $document): bool
    {
        $application = $document->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        if ($application?->status === ApplicationStatus::Draft
            || $document->status === DocumentStatus::Draft) {
            return false;
        }

        return $user->canAccessApplication($application)
            && ($user->hasPermission(Permission::DocumentsView)
                || $user->hasPermission(Permission::DocumentsVerify))
            && ($document->isSensitive() === false
                || $user->hasPermission(Permission::DocumentsViewSensitive));
    }

    public function download(User $user, ApplicationDocument $document): bool
    {
        $application = $document->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        if ($application?->status === ApplicationStatus::Draft
            || $document->status === DocumentStatus::Draft) {
            return false;
        }

        return $user->hasPermission(Permission::DocumentsDownload)
            && $user->canAccessApplication($application)
            && ($document->isSensitive() === false
                || $user->hasPermission(Permission::DocumentsViewSensitive));
    }

    public function verify(User $user, ApplicationDocument $document): bool
    {
        return $user->hasPermission(Permission::DocumentsVerify)
            && $user->canPerformTask($document->application, AssignmentTaskType::DocumentVerification);
    }
}
