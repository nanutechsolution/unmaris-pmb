<?php

namespace App\Livewire\Admin\Users;

use App\Enums\Role;
use App\Enums\UserType;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Role as RoleModel;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Support\AccessCatalog;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['title' => 'Manajemen Pengguna', 'section' => 'Sistem'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $role = '';

    #[Url(history: true)]
    public string $active = '';

    #[Url(history: true)]
    public string $academic_year = '';

    public bool $showForm = false;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showAccess = false;

    public ?int $accessUserId = null;

    /** @var array<string, mixed> */
    public array $accessForm = [];

    public function mount(): void
    {
        Gate::authorize('users.view');

        // Ikuti konteks Tahun Akademik aktif. Periode aktif adalah mekanisme
        // yang sudah dipakai halaman admin lain, sedangkan academic_years
        // menjadi cadangan bila tidak ada periode aktif.
        $activeYearId = AdmissionPeriod::current()?->academic_year_id
            ?? AcademicYear::active()?->id
            ?? AcademicYear::query()->orderByDesc('starts_on')->value('id');

        if ($this->academic_year === '') {
            $this->academic_year = (string) ($activeYearId ?? '');
        } elseif (! AcademicYear::query()->whereKey($this->academic_year)->exists()) {
            $this->academic_year = (string) ($activeYearId ?? '');
        }

        $this->resetForm();
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'role', 'active', 'academic_year'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        Gate::authorize('users.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('users.create');

        $this->form['email'] = Str::lower(trim((string) $this->form['email']));
        $this->form['nomor_hp'] = preg_replace('/\D+/', '', (string) $this->form['nomor_hp']) ?? '';

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'min:3', 'max:255'],
            'form.email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'form.nomor_hp' => ['nullable', 'string', 'regex:/^0[0-9]{9,14}$/'],
            'form.role' => ['required', Rule::in([Role::Admin->value, Role::Akademik->value, Role::Keuangan->value])],
            'form.user_type' => ['required', Rule::in(array_keys(UserType::options()))],
            'form.unit_name' => ['nullable', 'string', 'max:150'],
            'form.access_expires_at' => ['nullable', 'date'],
            'form.scope_mode' => ['required', Rule::in(['all', 'scoped'])],
            'form.roles' => ['array'],
            'form.roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'form.password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'form.nomor_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
            'form.email.unique' => 'Email sudah terdaftar.',
        ]);

        $roles = $validated['form']['roles'] ?: AccessCatalog::rolesForLegacyRole(Role::from($validated['form']['role']));
        $userType = UserType::from($validated['form']['user_type']);

        $user = new User([
            'name' => $validated['form']['name'],
            'email' => $validated['form']['email'],
            'nomor_hp' => $validated['form']['nomor_hp'] ?: null,
            'password' => Hash::make($validated['form']['password']),
        ]);
        $user->forceFill([
            'role' => $this->legacyRoleFor($userType, $roles),
            'user_type' => $userType,
            'unit_name' => $validated['form']['unit_name'] ?: null,
            'access_expires_at' => $validated['form']['access_expires_at'] ?: null,
            'scope_mode' => $validated['form']['scope_mode'],
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        if ($roles !== []) {
            $user->syncRoles($roles);
        }

        Audit::log(
            'access.user_created',
            'Membuat akun pengguna baru.',
            ['roles' => $roles, 'user_type' => $userType->value],
            subjectType: User::class,
            subjectId: $user->id,
            after: $user->only(['name', 'email', 'user_type', 'unit_name', 'scope_mode', 'access_expires_at']) + ['roles' => $roles],
        );

        session()->flash('status', 'Akun petugas berhasil dibuat.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('users.deactivate');

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->addError('action', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        if ($user->is_active && $this->isLastSuperAdmin($user)) {
            $this->addError('action', 'Minimal harus ada satu Super Admin aktif.');

            return;
        }

        $before = $user->is_active;
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        Audit::log(
            'access.user_status_changed',
            'Mengubah status aktif akun '.$user->name.'.',
            ['is_active' => $user->is_active],
            subjectType: User::class,
            subjectId: $user->id,
            before: ['is_active' => $before],
            after: ['is_active' => $user->is_active],
        );

        session()->flash('status', 'Status akun '.$user->name.' diperbarui.');
    }

    /**
     * Legacy single-role selector kept for backward compatibility. It maps the
     * old role to the new Spatie role template so access is preserved.
     */
    public function updateRole(int $id, string $role): void
    {
        Gate::authorize('users.assign_roles');

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->addError('action', 'Anda tidak dapat mengubah peran akun sendiri.');

            return;
        }

        $newRole = Role::tryFrom($role);
        if (! $newRole || $newRole === Role::Camaba) {
            $this->addError('action', 'Peran yang dipilih tidak valid.');

            return;
        }

        if ($this->isLastSuperAdmin($user) && $newRole !== Role::Admin) {
            $this->addError('action', 'Minimal harus ada satu administrator.');

            return;
        }

        $beforeRoles = $user->getRoleNames()->all();
        $beforeLegacy = $user->role?->value;
        $roles = AccessCatalog::rolesForLegacyRole($newRole);

        $user->forceFill(['role' => $newRole])->save();
        $user->syncRoles($roles);

        Audit::log(
            'access.user_roles_changed',
            'Mengubah peran akun '.$user->name.' melalui pemilih peran lama.',
            ['roles' => $roles],
            subjectType: User::class,
            subjectId: $user->id,
            before: ['roles' => $beforeRoles, 'legacy_role' => $beforeLegacy],
            after: ['roles' => $roles, 'legacy_role' => $newRole->value],
        );

        session()->flash('status', 'Peran akun '.$user->name.' diperbarui.');
    }

    public function openAccess(int $id): void
    {
        Gate::authorize('users.update');

        $user = User::with(['roles', 'dataScopes'])->findOrFail($id);

        $this->accessUserId = $user->id;
        $this->accessForm = [
            'user_type' => $user->user_type?->value ?? UserType::Internal->value,
            'unit_name' => $user->unit_name ?? '',
            'access_expires_at' => $user->access_expires_at?->toDateString() ?? '',
            'scope_mode' => $user->scope_mode ?? 'all',
            'roles' => $user->roles->pluck('name')->all(),
            'scopes' => $user->dataScopes->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                ? UserDataScope::TYPE_ALL
                : $scope->scope_type.':'.$scope->scope_id)->all(),
        ];
        $this->resetErrorBag();
        $this->showAccess = true;
    }

    public function closeAccess(): void
    {
        $this->showAccess = false;
        $this->accessUserId = null;
        $this->accessForm = [];
        $this->resetErrorBag();
    }

    public function saveAccess(): void
    {
        Gate::authorize('users.update');
        Gate::authorize('scopes.manage');

        $user = User::with(['roles', 'dataScopes'])->findOrFail($this->accessUserId);

        if ($user->id === auth()->id()) {
            $this->addError('action', 'Anda tidak dapat mengubah akses akun sendiri.');

            return;
        }

        $validated = $this->validate([
            'accessForm.user_type' => ['required', Rule::in(array_keys(UserType::options()))],
            'accessForm.unit_name' => ['nullable', 'string', 'max:150'],
            'accessForm.access_expires_at' => ['nullable', 'date'],
            'accessForm.scope_mode' => ['required', Rule::in(['all', 'scoped'])],
            'accessForm.roles' => ['array'],
            'accessForm.roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'accessForm.scopes' => ['array'],
            'accessForm.scopes.*' => ['string', 'regex:/^(all|period:[0-9]+|wave:[0-9]+|program:[0-9]+)$/'],
        ]);

        $userType = UserType::from($validated['accessForm']['user_type']);
        $roles = $validated['accessForm']['roles'] ?? [];

        if ($userType !== UserType::Camaba && $roles === []) {
            $this->addError('accessForm.roles', 'Petugas wajib memiliki minimal satu role.');

            return;
        }

        $before = $user->only(['user_type', 'unit_name', 'access_expires_at', 'scope_mode'])
            + [
                'roles' => $user->roles->pluck('name')->all(),
                'scopes' => $user->dataScopes->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                    ? UserDataScope::TYPE_ALL
                    : $scope->scope_type.':'.$scope->scope_id)->all(),
            ];

        DB::transaction(function () use ($user, $userType, $roles, $validated) {
            $user->forceFill([
                'role' => $this->legacyRoleFor($userType, $roles),
                'user_type' => $userType,
                'unit_name' => $validated['accessForm']['unit_name'] ?: null,
                'access_expires_at' => $validated['accessForm']['access_expires_at'] ?: null,
                'scope_mode' => $validated['accessForm']['scope_mode'],
            ])->save();

            $user->syncRoles($roles);
            $user->dataScopes()->delete();

            foreach ($validated['accessForm']['scopes'] ?? [] as $value) {
                if ($value === UserDataScope::TYPE_ALL) {
                    $user->dataScopes()->create([
                        'scope_type' => UserDataScope::TYPE_ALL,
                        'scope_id' => null,
                        'granted_by' => auth()->id(),
                    ]);

                    continue;
                }

                [$type, $scopeId] = explode(':', $value, 2);

                $user->dataScopes()->create([
                    'scope_type' => $type,
                    'scope_id' => (int) $scopeId,
                    'granted_by' => auth()->id(),
                ]);
            }
        });

        Audit::log(
            'access.user_updated',
            'Memperbarui role, tipe akun, atau data scope pengguna.',
            [],
            subjectType: User::class,
            subjectId: $user->id,
            before: $before,
            after: $user->fresh()->only(['user_type', 'unit_name', 'access_expires_at', 'scope_mode'])
                + [
                    'roles' => $user->fresh()->getRoleNames()->all(),
                    'scopes' => $user->fresh()->dataScopes->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                        ? UserDataScope::TYPE_ALL
                        : $scope->scope_type.':'.$scope->scope_id)->all(),
                ],
        );

        session()->flash('status', 'Akses akun '.$user->name.' berhasil diperbarui.');
        $this->closeAccess();
    }

    public function sendResetLink(int $id): void
    {
        Gate::authorize('users.update');

        $user = User::findOrFail($id);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            session()->flash('status', 'Tautan reset kata sandi dikirim ke '.$user->email.'.');
        } else {
            $this->addError('action', 'Tautan reset gagal dikirim. Periksa konfigurasi email.');
        }
    }

    private function resetForm(): void
    {
        $this->form = [
            'name' => '',
            'email' => '',
            'nomor_hp' => '',
            'role' => Role::Akademik->value,
            'user_type' => UserType::Internal->value,
            'unit_name' => '',
            'access_expires_at' => '',
            'scope_mode' => 'all',
            'roles' => AccessCatalog::rolesForLegacyRole(Role::Akademik),
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->resetErrorBag();
    }

    private function isLastSuperAdmin(User $user): bool
    {
        if (! $user->isSuperAdmin()) {
            return false;
        }

        return User::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->where('role', Role::Admin->value)
                    ->orWhereHas('roles', fn ($role) => $role->where('name', 'super_admin'));
            })
            ->count() <= 1;
    }

    /** @param array<int, string> $roles */
    private function legacyRoleFor(UserType $type, array $roles): Role
    {
        if ($type === UserType::Camaba) {
            return Role::Camaba;
        }

        if ($type === UserType::External) {
            return Role::External;
        }

        if (in_array('super_admin', $roles, true)) {
            return Role::Admin;
        }

        if (in_array('verifikator_keuangan', $roles, true) && count($roles) === 1) {
            return Role::Keuangan;
        }

        return Role::Akademik;
    }

    public function render()
    {
        $academicYearId = $this->academic_year !== '' ? (int) $this->academic_year : null;

        $users = User::query()
            ->with(['roles'])
            // Akun petugas bersifat global dan selalu tampil. Akun calon
            // mahasiswa dibatasi lewat relasi pendaftaran -> periode ->
            // tahun akademik. whereHas memakai EXISTS sehingga satu akun
            // dengan beberapa pendaftaran pada tahun yang sama tetap muncul
            // satu kali.
            ->when($academicYearId, function ($query) use ($academicYearId) {
                $query->where(function ($query) use ($academicYearId) {
                    $query->where('role', '!=', Role::Camaba->value)
                        ->orWhereHas('applications', function ($applications) use ($academicYearId) {
                            $applications->whereHas(
                                'admissionPeriod',
                                fn ($period) => $period->where('academic_year_id', $academicYearId),
                            );
                        });
                });
            })
            ->when($this->search !== '', function ($query) {
                $term = '%'.strtolower($this->search).'%';

                $query->where(function ($user) use ($term) {
                    $user->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$term]);
                });
            })
            ->when($this->role !== '', fn ($query) => $query->where('role', $this->role))
            ->when($this->active !== '', fn ($query) => $query->where('is_active', (bool) $this->active))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.admin.users.index', [
            'users' => $users,
            'roles' => collect(Role::options())
                ->except([Role::Camaba->value, Role::External->value])
                ->all(),
            'staffRoles' => RoleModel::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'userTypes' => UserType::options(),
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'waves' => AdmissionWave::query()->orderBy('name')->get(),
            'programs' => StudyProgram::query()->orderBy('name')->get(),
        ]);
    }
}
