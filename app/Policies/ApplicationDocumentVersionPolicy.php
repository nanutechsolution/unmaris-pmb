<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\Permission;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\User;

class ApplicationDocumentVersionPolicy
{
    public function view(User $user, ApplicationDocumentVersion $version): bool
    {
        $application = $version->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        if ($application?->status === ApplicationStatus::Draft
            || $version->status === DocumentStatus::Draft) {
            return false;
        }

        return $user->canAccessApplication($application)
            && ($user->hasPermission(Permission::DocumentsView)
                || $user->hasPermission(Permission::DocumentsVerify))
            && ($this->isSensitive($version) === false
                || $user->hasPermission(Permission::DocumentsViewSensitive));
    }

    public function download(User $user, ApplicationDocumentVersion $version): bool
    {
        $application = $version->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        if ($application?->status === ApplicationStatus::Draft
            || $version->status === DocumentStatus::Draft) {
            return false;
        }

        return $user->hasPermission(Permission::DocumentsDownload)
            && $user->canAccessApplication($application)
            && ($this->isSensitive($version) === false
                || $user->hasPermission(Permission::DocumentsViewSensitive));
    }

    private function isSensitive(ApplicationDocumentVersion $version): bool
    {
        return in_array(
            $version->requirement?->code,
            ApplicationDocument::SENSITIVE_REQUIREMENT_CODES,
            true,
        );
    }
}
