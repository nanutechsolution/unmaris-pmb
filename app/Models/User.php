<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\Permission;
use App\Enums\UserType;
use App\Models\Role as RoleModel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable;

    /**
     * Role and is_active are intentionally NOT mass assignable. They are
     * changed explicitly through forceFill() by trusted services only.
     */
    protected $fillable = [
        'name',
        'email',
        'nomor_hp',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'nomor_hp_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'user_type' => UserType::class,
            'access_expires_at' => 'datetime',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(ApplicantProfile::class);
    }

    public function education(): HasOne
    {
        return $this->hasOne(ApplicantEducation::class);
    }

    public function family(): HasOne
    {
        return $this->hasOne(ApplicantFamily::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function committeeMemberships(): HasMany
    {
        return $this->hasMany(CommitteeMember::class);
    }

    public function dataScopes(): HasMany
    {
        return $this->hasMany(UserDataScope::class);
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class);
    }

    public function currentApplication(): ?Application
    {
        return $this->applications()->with('admissionPeriod')->latest('id')->first();
    }

    /**
     * Account classification. Being staff only opens the staff portal; the
     * assigned roles still decide every feature permission.
     */
    public function isStaff(): bool
    {
        return $this->user_type !== UserType::Camaba;
    }

    public function isExternal(): bool
    {
        return $this->user_type === UserType::External;
    }

    public function accountExpired(): bool
    {
        return $this->access_expires_at !== null && $this->access_expires_at->isPast();
    }

    /**
     * Roles assigned to this account that may be selected as the active role.
     *
     * @return Collection<int, RoleModel>
     */
    public function availableRoles(): Collection
    {
        return $this->roles()
            ->where('roles.is_active', true)
            ->orderBy('roles.sort_order')
            ->get();
    }

    /**
     * The role explicitly selected for this session. Returns null when the
     * user has not selected a role or the stored role is no longer assigned.
     */
    public function activeRoleName(): ?string
    {
        if (! app()->bound('session')) {
            return null;
        }

        $name = session('active_role');

        if (! is_string($name) || $name === '') {
            return null;
        }

        return $this->roles()
            ->where('roles.name', $name)
            ->where('roles.is_active', true)
            ->exists()
            ? $name
            : null;
    }

    public function activeRole(): ?RoleModel
    {
        $name = $this->activeRoleName();

        return $name ? $this->roles()->where('name', $name)->first() : null;
    }

    /**
     * Store the active role in the session. A user can never switch to a role
     * that is not assigned to their own account.
     */
    public function setActiveRole(?string $name): bool
    {
        if (! app()->bound('session')) {
            return false;
        }

        if ($name === null || $name === '') {
            session()->forget('active_role');

            return true;
        }

        $assigned = $this->roles()->where('name', $name)->where('is_active', true)->exists();

        if (! $assigned) {
            return false;
        }

        session(['active_role' => $name]);

        return true;
    }

    public function hasStaffRole(string $name): bool
    {
        return $this->roles()->where('name', $name)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasStaffRole('super_admin');
    }

    /**
     * Effective permissions come exclusively from the assigned, active roles.
     * There is no second/legacy source of authority.
     */
    public function hasPermission(Permission $permission): bool
    {
        if (! $this->is_active || $this->accountExpired()) {
            return false;
        }

        $roles = $this->roles()->with('permissions')->get()
            ->where('is_active', true);

        // Super Admin remains authoritative, regardless of the active role.
        if ($roles->contains('name', 'super_admin')) {
            return true;
        }

        if ($roles->isEmpty()) {
            return false;
        }

        $active = $this->activeRoleName();

        if ($active !== null) {
            $selected = $roles->firstWhere('name', $active);

            return $selected
                ? $selected->permissions->contains('name', $permission->value)
                : false;
        }

        // Without an explicit selection the union of all active assigned roles
        // is used.
        return $roles->contains(
            fn (RoleModel $role) => $role->permissions->contains('name', $permission->value),
        );
    }

    public function isAssignedTo(
        Application $application,
        AssignmentTaskType|array|null $tasks = null,
        bool $openOnly = true,
    ): bool {
        $tasks = $tasks === null
            ? null
            : (is_array($tasks) ? $tasks : [$tasks]);

        return $this->staffAssignments()
            ->where('application_id', $application->id)
            ->when($tasks, function ($query) use ($tasks) {
                $query->whereIn('task_type', array_map(
                    fn (AssignmentTaskType|string $task) => $task instanceof AssignmentTaskType ? $task->value : $task,
                    $tasks,
                ));
            })
            ->when($openOnly, fn ($query) => $query->whereIn('status', [
                AssignmentStatus::Assigned->value,
                AssignmentStatus::InProgress->value,
            ]))
            ->exists();
    }

    /**
     * Data-scope and assignment aware access check for a single application.
     * Direct URL access, detail pages and private downloads all use this.
     */
    public function canAccessApplication(Application $application): bool
    {
        if ($this->id === $application->user_id) {
            return true;
        }

        if ($this->isSuperAdmin() || $this->hasAllDataScope()) {
            return true;
        }

        if ($this->isAssignedTo($application)) {
            return true;
        }

        foreach ($this->dataScopes()->get() as $scope) {
            if ($scope->scope_type === UserDataScope::TYPE_ALL) {
                return true;
            }

            if ($scope->scope_type === UserDataScope::TYPE_PERIOD
                && (int) $scope->scope_id === (int) $application->admission_period_id) {
                return true;
            }

            if ($scope->scope_type === UserDataScope::TYPE_WAVE
                && (int) $scope->scope_id === (int) $application->admission_wave_id) {
                return true;
            }

            if ($scope->scope_type === UserDataScope::TYPE_STUDY_PROGRAM) {
                $programs = array_filter([
                    $application->study_program_choice_1_id,
                    $application->study_program_choice_2_id,
                    $application->accepted_study_program_id,
                ]);

                if (in_array((int) $scope->scope_id, array_map('intval', $programs), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Assignment-based action check. Users with the "all" scope keep their
     * historic global access until an administrator narrows them.
     */
    public function canPerformTask(Application $application, AssignmentTaskType $task): bool
    {
        if (! $this->canAccessApplication($application)) {
            return false;
        }

        if ($this->isSuperAdmin() || $this->hasAllDataScope()) {
            return true;
        }

        return $this->isAssignedTo($application, $task);
    }

    /**
     * Data scope is stored only in user_data_scopes. An explicit "all" row is
     * the single way to grant global visibility.
     */
    public function hasAllDataScope(): bool
    {
        return $this->dataScopes()
            ->where('scope_type', UserDataScope::TYPE_ALL)
            ->exists();
    }

    public function roleSummary(): string
    {
        $labels = $this->roles()->orderBy('sort_order')->pluck('label', 'name');

        if ($labels->isEmpty()) {
            return 'Tanpa role';
        }

        return $labels->map(fn ($label, $name) => $label ?: str($name)->replace('_', ' ')->title())->implode(', ');
    }

    public function displayRole(): string
    {
        return $this->roles()->exists()
            ? $this->roleSummary()
            : ($this->user_type?->label() ?? 'Tanpa akses');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmailNotification);
    }

    public function hasVerifiedPhone(): bool
    {
        return $this->nomor_hp_verified_at !== null;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \Illuminate\Auth\Notifications\ResetPassword($token));
    }
}
