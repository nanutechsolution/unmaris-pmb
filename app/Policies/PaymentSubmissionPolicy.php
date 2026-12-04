<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\PaymentSubmission;
use App\Models\User;

class PaymentSubmissionPolicy
{
    public function view(User $user, PaymentSubmission $submission): bool
    {
        return $user->id === $submission->application->user_id
            || $user->hasPermission(Permission::PaymentsVerify);
    }
}
