<?php

namespace App\Policies;

use App\Enums\AssignmentTaskType;
use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        $application = $payment->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        return $user->canAccessApplication($application)
            && ($user->hasPermission(Permission::PaymentsView)
                || $user->hasPermission(Permission::PaymentsVerify));
    }

    public function download(User $user, Payment $payment): bool
    {
        $application = $payment->application;

        if ($user->id === $application?->user_id) {
            return true;
        }

        return $user->hasPermission(Permission::PaymentsView)
            && $user->canAccessApplication($application);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::PaymentsVerify)
            && $user->canPerformTask($payment->application, AssignmentTaskType::PaymentVerification);
    }
}
