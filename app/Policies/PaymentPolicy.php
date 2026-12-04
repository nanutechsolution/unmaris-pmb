<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return $user->id === $payment->application->user_id
            || $user->hasPermission(Permission::PaymentsVerify);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::PaymentsVerify);
    }
}
