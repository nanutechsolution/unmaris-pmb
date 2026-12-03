<?php

namespace App\Policies;

use App\Models\Pendaftar;
use App\Models\User;

class PendaftarPolicy
{
    /**
     * Determine whether the user can view the applicant list.
     *
     * All PMB staff roles work from the same applicant list; the actions
     * available inside it are narrowed by the abilities below.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isAkademik() || $user->isKeuangan();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Pendaftar $pendaftar): bool
    {
        if ($user->isAdmin() || $user->isAkademik() || $user->isKeuangan()) {
            return true;
        }

        // Camaba can only view their own pendaftar.
        return $user->isCamaba() && $pendaftar->user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only admins can create new pendaftar records via the admin panel.
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model in general.
     *
     * Specific actions (payments, documents, selection) are additionally
     * guarded by the dedicated abilities below.
     */
    public function update(User $user, Pendaftar $pendaftar): bool
    {
        return $this->view($user, $pendaftar) && ! $user->isCamaba();
    }

    /**
     * Payment verification belongs to finance (and the super admin).
     */
    public function verifyPayment(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin() || $user->isKeuangan();
    }

    /**
     * Document checks and applicant data corrections belong to academic staff
     * (and the super admin).
     */
    public function manageDocuments(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin() || $user->isAkademik();
    }

    /**
     * Selection, scheduling, scoring and final decisions belong to academic
     * staff (and the super admin).
     */
    public function manageSelection(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin() || $user->isAkademik();
    }

    /**
     * SIAKAD synchronization belongs to academic staff (and the super admin).
     */
    public function syncToSiakad(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin() || $user->isAkademik();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Pendaftar $pendaftar): bool
    {
        // Destructive actions are reserved for the super admin.
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Pendaftar $pendaftar): bool
    {
        return $user->isAdmin();
    }

    /**
     * Helper: Check if user can access specific pendaftar based on assignment.
     */
    public function canManage($user, Pendaftar $pendaftar): bool
    {
        return $this->view($user, $pendaftar) && $this->update($user, $pendaftar);
    }
}
