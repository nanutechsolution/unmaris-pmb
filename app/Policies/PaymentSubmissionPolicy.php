<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\PaymentSubmission;
use App\Models\User;

class PaymentSubmissionPolicy
{
    public function view(User $user, PaymentSubmission $submission): bool
    {
        $application = $submission->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        return $user->canAccessApplication($application)
            && ($user->hasPermission(Permission::PaymentsView)
                || $user->hasPermission(Permission::PaymentsVerify));
    }

    public function download(User $user, PaymentSubmission $submission): bool
    {
        $application = $submission->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        return $user->hasPermission(Permission::PaymentsView)
            && $user->canAccessApplication($application);
    }
}
