<?php

namespace App\Policies;

use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PendaftarPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // Admin can view all pendaftars for dashboard/stats
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Pendaftar $pendaftar): bool
    {
        // Admin can view any pendaftar
        if ($user->isAdmin()) {
            return true;
        }

        // Akademik can view pendaftars assigned to them for seleksi
        if ($user->isAkademik()) {
            return $pendaftar->user_id === $user->id;
        }

        // Keuangan can view pendaftars for payment verification
        if ($user->isKeuangan()) {
            return true; // Keuangan can view all for verification purposes
        }

        // Camaba can only view their own pendaftar
        if ($user->isCamaba()) {
            return $pendaftar->user_id === $user->id;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        // Only admins can create new pendaftar records via admin panel
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Pendaftar $pendaftar): bool
    {
        // Admin can update any pendaftar
        if ($user->isAdmin()) {
            return true;
        }

        // Akademik can update seleksi data (nilai, jadwal, catatan) for assigned pendaftars
        if ($user->isAkademik()) {
            return $pendaftar->user_id === $user->id;
        }

        // Keuangan can update payment status
        if ($user->isKeuangan()) {
            return true; // For payment verification
        }

        // Camaba cannot update their own pendaftar status (handled by workflow)
        if ($user->isCamaba()) {
            return false;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Pendaftar $pendaftar): bool
    {
        // Only admin can delete pendaftar records (and only with valid reason)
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