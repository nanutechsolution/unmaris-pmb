<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CommissionPayout;
use App\Models\ReferralCommission;
use App\Models\User;

class CommissionPayoutPolicy
{
    public function view(User $user, CommissionPayout $payout): bool
    {
        return $this->canAccessAllItems($user, $payout);
    }

    public function download(User $user, CommissionPayout $payout): bool
    {
        return $this->canAccessAllItems($user, $payout);
    }

    /**
     * A payout is only visible when the user holds the referral permission
     * AND every commission inside it is visible under the same visibleTo
     * semantics as the commission list. One visible item is never enough.
     */
    private function canAccessAllItems(User $user, CommissionPayout $payout): bool
    {
        if (! $user->hasPermission(Permission::ReferralsManage)) {
            return false;
        }

        $commissionIds = $payout->items()->pluck('commission_id')->unique();

        if ($commissionIds->isEmpty()) {
            return false;
        }

        $visibleCount = ReferralCommission::query()
            ->whereIn('id', $commissionIds->all())
            ->visibleTo($user)
            ->count();

        return $visibleCount === $commissionIds->count();
    }
}
