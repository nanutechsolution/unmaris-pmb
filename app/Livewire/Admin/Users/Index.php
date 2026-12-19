<?php

namespace App\Livewire\Admin\Users;

use App\Enums\UserType;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Role as RoleModel;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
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

#[Layout('layouts.admin', ['title' => 'Manajemen Petugas', 'section' => 'Sistem'])]
class Index extends Component
{
    use WithPagination;

    public int $perPage = 15;

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $role = '';

    #[Url(history: true)]
    public string $active = '';

    #[Url(history: true)]
    public string $academic_year = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public bool $showDetail = false;

    public ?int $detailUserId = null;

    public ?int $confirmingUserId = null;

    public string $confirmKind = '';

    public string $confirmName = '';

    public string $confirmEmail = '';

    public bool $confirmCurrentActive = false;

    public function mount(): void
    {
        Gate::authorize('users.view');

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

    public function edit(int $id): void
    {
        Gate::authorize('users.update');

        $user = User::with(['roles', 'dataScopes'])->findOrFail($id);

        if ($user->user_type === UserType::Camaba) {
            $this->addError('action', 'Akun calon mahasiswa tidak dapat diubah dari Manajemen Petugas.');

            return;
        }

        $this->editingId = $user->id;
        $this->form = [
            'name' => $user->name,
            'email' => $user->email,
            'nomor_hp' => $user->nomor_hp ?? '',
            'user_type' => $user->user_type?->value ?? UserType::Internal->value,
            'unit_name' => $user->unit_name ?? '',
            'access_expires_at' => $user->access_expires_at?->toDateString() ?? '',
            'roles' => $user->roles
                ->where('is_active', true)
                ->pluck('name')
                ->values()
                ->all(),
            'scopes' => $user->dataScopes
                ->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                    ? UserDataScope::TYPE_ALL
                    : $scope->scope_type.':'.$scope->scope_id)
                ->values()
                ->all(),
            'is_active' => $user->is_active,
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize($this->editingId ? 'users.update' : 'users.create');

        $this->form['email'] = Str::lower(trim((string) ($this->form['email'] ?? '')));

        $phone = preg_replace('/\D+/', '', (string) ($this->form['nomor_hp'] ?? '')) ?? '';
        $this->form['nomor_hp'] = $phone !== '' ? $phone : null;

        // Livewire writes empty inputs as empty strings. Convert them to null
        // so the "nullable" rules apply instead of failing on "".
        foreach (['unit_name', 'access_expires_at', 'password', 'password_confirmation'] as $field) {
            if (($this->form[$field] ?? null) === '') {
                $this->form[$field] = null;
            }
        }

        $this->form['roles'] = array_values(array_unique((array) ($this->form['roles'] ?? [])));
        $this->form['scopes'] = array_values(array_unique((array) ($this->form['scopes'] ?? [])));

        $passwordRules = $this->editingId
            ? ['nullable', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()]
            : ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()];

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'min:3', 'max:255'],
            'form.email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingId),
            ],
            'form.nomor_hp' => ['nullable', 'string', 'regex:/^0[0-9]{9,14}$/'],
            'form.user_type' => [
                'required',
                Rule::in([UserType::Internal->value, UserType::External->value]),
            ],
            'form.unit_name' => ['nullable', 'string', 'max:150'],
            'form.access_expires_at' => [
                'nullable',
                'date',
                'after_or_equal:today',
                'required_if:form.user_type,'.UserType::External->value,
            ],
            'form.roles' => ['required', 'array', 'min:1'],
            'form.roles.*' => [
                'string',
                Rule::exists('roles', 'name')->where('guard_name', 'web')->where('is_active', true),
            ],
            'form.scopes' => ['required', 'array', 'min:1'],
            'form.scopes.*' => ['string', 'regex:/^(all|period:[0-9]+|wave:[0-9]+|program:[0-9]+)$/'],
            'form.is_active' => ['boolean'],
            'form.password' => $passwordRules,
        ], $this->validationMessages(), $this->validationAttributes());

        $roles = $validated['form']['roles'];
        $scopes = $validated['form']['scopes'];
        $isActive = (bool) ($validated['form']['is_active'] ?? true);
        $userType = UserType::from($validated['form']['user_type']);

        if (in_array('super_admin', $roles, true) && ! auth()->user()->isSuperAdmin()) {
            $this->addError('form.roles', 'Hanya Super Admin yang dapat memberikan role Super Admin.');

            return;
        }

        $existing = $this->editingId ? User::with('roles')->findOrFail($this->editingId) : null;

        if ($existing && $existing->user_type === UserType::Camaba) {
            $this->addError('action', 'Akun calon mahasiswa tidak dapat diubah dari Manajemen Petugas.');

            return;
        }

        if ($existing && $existing->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            $this->addError('form.roles', 'Hanya Super Admin yang dapat mengubah akun Super Admin.');

            return;
        }

        if ($existing && $existing->id === auth()->id()) {
            if (! $isActive) {
                $this->addError('form.is_active', 'Anda tidak dapat menonaktifkan akun sendiri.');

                return;
            }

            $currentRoles = $existing->roles->pluck('name')->sort()->values()->all();
            $newRoles = collect($roles)->sort()->values()->all();

            if ($currentRoles !== $newRoles) {
                $this->addError('form.roles', 'Anda tidak dapat mengubah role akun sendiri.');

                return;
            }
        }

        if ($existing
            && $existing->isSuperAdmin()
            && $this->isLastSuperAdmin($existing)
            && (! in_array('super_admin', $roles, true) || ! $isActive)) {
            $this->addError('form.roles', 'Minimal harus ada satu Super Admin aktif.');

            return;
        }

        $before = $existing ? [
            'name' => $existing->name,
            'email' => $existing->email,
            'nomor_hp' => $existing->nomor_hp,
            'user_type' => $existing->user_type?->value,
            'unit_name' => $existing->unit_name,
            'access_expires_at' => $existing->access_expires_at?->toDateString(),
            'is_active' => $existing->is_active,
            'roles' => $existing->roles->pluck('name')->sort()->values()->all(),
            'scopes' => $existing->dataScopes->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                ? UserDataScope::TYPE_ALL
                : $scope->scope_type.':'.$scope->scope_id)->sort()->values()->all(),
        ] : null;

        $user = DB::transaction(function () use ($validated, $roles, $scopes, $isActive, $userType, $existing) {
            $user = $existing ?? new User;

            $newPhone = $validated['form']['nomor_hp'] ?: null;
            $phoneUnchanged = $existing !== null && $existing->nomor_hp === $newPhone;

            $user->fill([
                'name' => $validated['form']['name'],
                'email' => $validated['form']['email'],
                'nomor_hp' => $newPhone,
            ]);

            if (! empty($validated['form']['password'])) {
                $user->password = Hash::make($validated['form']['password']);
            }

            $user->forceFill([
                'user_type' => $userType,
                'unit_name' => $validated['form']['unit_name'] ?: null,
                'access_expires_at' => $validated['form']['access_expires_at'] ?: null,
                'is_active' => $isActive,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'nomor_hp_verified_at' => $phoneUnchanged ? $existing?->nomor_hp_verified_at : null,
            ]);

            $user->save();
            $user->syncRoles($roles);
            $this->syncScopes($user, $scopes);

            return $user->fresh(['roles', 'dataScopes']);
        });

        Audit::log(
            $existing ? 'access.user_updated' : 'access.user_created',
            ($existing ? 'Memperbarui' : 'Membuat').' akun petugas '.$user->name.'.',
            ['roles' => $roles, 'user_type' => $userType->value],
            subjectType: User::class,
            subjectId: $user->id,
            before: $before,
            after: [
                'name' => $user->name,
                'email' => $user->email,
                'nomor_hp' => $user->nomor_hp,
                'user_type' => $user->user_type?->value,
                'unit_name' => $user->unit_name,
                'access_expires_at' => $user->access_expires_at?->toDateString(),
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('name')->sort()->values()->all(),
                'scopes' => $user->dataScopes->map(fn (UserDataScope $scope) => $scope->scope_type === UserDataScope::TYPE_ALL
                    ? UserDataScope::TYPE_ALL
                    : $scope->scope_type.':'.$scope->scope_id)->sort()->values()->all(),
            ],
        );

        session()->flash('status', $existing
            ? 'Akun '.$user->name.' berhasil diperbarui.'
            : 'Akun petugas '.$user->name.' berhasil dibuat.');

        $this->closeForm();
    }

    public function openConfirmToggle(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->confirmingUserId = $user->id;
        $this->confirmKind = 'toggle';
        $this->confirmName = $user->name;
        $this->confirmEmail = $user->email;
        $this->confirmCurrentActive = (bool) $user->is_active;
        $this->resetErrorBag('action');
    }

    public function openConfirmVerify(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->confirmingUserId = $user->id;
        $this->confirmKind = 'verify';
        $this->confirmName = $user->name;
        $this->confirmEmail = $user->email;
        $this->confirmCurrentActive = (bool) $user->is_active;
        $this->resetErrorBag('action');
    }

    public function openConfirmReset(int $id): void
    {
        $user = User::query()->findOrFail($id);

        $this->confirmingUserId = $user->id;
        $this->confirmKind = 'reset';
        $this->confirmName = $user->name;
        $this->confirmEmail = $user->email;
        $this->confirmCurrentActive = (bool) $user->is_active;
        $this->resetErrorBag('action');
    }

    public function closeConfirm(): void
    {
        $this->confirmingUserId = null;
        $this->confirmKind = '';
        $this->resetErrorBag('action');
    }

    public function confirmAction(): void
    {
        if (! $this->confirmingUserId) {
            return;
        }

        try {
            if ($this->confirmKind === 'reset') {
                $this->sendResetLink($this->confirmingUserId);
            } elseif ($this->confirmKind === 'verify') {
                $this->verifyEmail($this->confirmingUserId);
            } else {
                $this->toggleActive($this->confirmingUserId);
            }
        } catch (AuthorizationException) {
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk melakukan tindakan ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('users.deactivate');

        $user = User::with('roles')->findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->addError('action', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        if ($user->isSuperAdmin() && ! auth()->user()->isSuperAdmin()) {
            $this->addError('action', 'Hanya Super Admin yang dapat menonaktifkan akun Super Admin.');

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

    public function openDetail(int $id): void
    {
        Gate::authorize('users.view');

        $this->detailUserId = User::query()->whereKey($id)->value('id');
        $this->showDetail = $this->detailUserId !== null;
    }

    public function closeDetail(): void
    {
        $this->showDetail = false;
        $this->detailUserId = null;
    }

    public function verifyEmail(int $id): void
    {
        Gate::authorize('users.update');

        $user = User::findOrFail($id);

        if ($user->hasVerifiedEmail()) {
            $this->addError('action', 'Email akun ini sudah terverifikasi.');

            return;
        }

        $before = $user->email_verified_at?->toDateTimeString();
        $user->forceFill(['email_verified_at' => now()])->save();

        Audit::log(
            'access.user_email_verified_manually',
            'Memverifikasi email akun '.$user->name.' secara manual.',
            ['channel' => 'manual_admin'],
            subjectType: User::class,
            subjectId: $user->id,
            before: ['email_verified_at' => $before],
            after: ['email_verified_at' => $user->email_verified_at?->toDateTimeString()],
        );

        session()->flash('status', 'Email akun '.$user->name.' berhasil diverifikasi manual.');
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

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'name' => '',
            'email' => '',
            'nomor_hp' => '',
            'user_type' => UserType::Internal->value,
            'unit_name' => '',
            'access_expires_at' => '',
            'roles' => [],
            'scopes' => [UserDataScope::TYPE_ALL],
            'is_active' => true,
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->resetErrorBag();
    }

    /** @param array<int, string> $scopes */
    private function syncScopes(User $user, array $scopes): void
    {
        $user->dataScopes()->delete();

        if (in_array(UserDataScope::TYPE_ALL, $scopes, true)) {
            $user->dataScopes()->create([
                'scope_type' => UserDataScope::TYPE_ALL,
                'scope_id' => null,
                'granted_by' => auth()->id(),
            ]);

            return;
        }

        foreach ($scopes as $value) {
            [$type, $scopeId] = explode(':', $value, 2);

            $user->dataScopes()->create([
                'scope_type' => $type,
                'scope_id' => (int) $scopeId,
                'granted_by' => auth()->id(),
            ]);
        }
    }

    private function isLastSuperAdmin(User $user): bool
    {
        if (! $user->isSuperAdmin()) {
            return false;
        }

        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query
                ->where('roles.name', 'super_admin')
                ->where('roles.is_active', true))
            ->count() <= 1;
    }

    /** @return array<string, string> */
    private function validationMessages(): array
    {
        return [
            'form.name.required' => 'Nama lengkap wajib diisi.',
            'form.name.min' => 'Nama lengkap minimal 3 karakter.',
            'form.name.max' => 'Nama lengkap maksimal 255 karakter.',
            'form.email.required' => 'Email wajib diisi.',
            'form.email.email' => 'Format email tidak valid.',
            'form.email.unique' => 'Email sudah digunakan akun lain.',
            'form.nomor_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
            'form.user_type.required' => 'Tipe akun wajib dipilih.',
            'form.user_type.in' => 'Tipe akun tidak valid.',
            'form.unit_name.max' => 'Nama unit/institusi maksimal 150 karakter.',
            'form.access_expires_at.date' => 'Tanggal berakhir akses tidak valid.',
            'form.access_expires_at.after_or_equal' => 'Tanggal berakhir akses tidak boleh di masa lalu.',
            'form.access_expires_at.required_if' => 'Masa akses wajib diisi untuk akun eksternal.',
            'form.roles.required' => 'Pilih minimal satu role untuk petugas.',
            'form.roles.min' => 'Pilih minimal satu role untuk petugas.',
            'form.roles.*.exists' => 'Role yang dipilih tidak valid atau sudah tidak aktif.',
            'form.scopes.required' => 'Pilih minimal satu cakupan data.',
            'form.scopes.min' => 'Pilih minimal satu cakupan data.',
            'form.scopes.*.regex' => 'Cakupan data yang dipilih tidak valid.',
            'form.is_active.boolean' => 'Status akun tidak valid.',
            'form.password.required' => 'Kata sandi wajib diisi.',
            'form.password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'form.password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        return [
            'form.name' => 'nama lengkap',
            'form.email' => 'email',
            'form.nomor_hp' => 'nomor HP',
            'form.user_type' => 'tipe akun',
            'form.unit_name' => 'unit/institusi',
            'form.access_expires_at' => 'masa akses',
            'form.roles' => 'role',
            'form.scopes' => 'cakupan data',
            'form.password' => 'kata sandi',
        ];
    }

    public function render()
    {
        $academicYearId = $this->academic_year !== '' ? (int) $this->academic_year : null;

        $users = User::query()
            ->with(['roles', 'dataScopes'])
            // Staff accounts are global. Applicant accounts are limited to the
            // selected academic year through their application period.
            ->when($academicYearId, function ($query) use ($academicYearId) {
                $query->where(function ($query) use ($academicYearId) {
                    $query->where('user_type', '!=', UserType::Camaba->value)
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
            ->when($this->role !== '', fn ($query) => $query->whereHas(
                'roles',
                fn ($role) => $role->where('roles.name', $this->role),
            ))
            ->when($this->active !== '', fn ($query) => $query->where('is_active', (bool) $this->active))
            ->orderBy('name')
            ->paginate($this->perPage);

        $detailUser = $this->detailUserId
            ? User::with(['roles', 'dataScopes'])->withCount(['staffAssignments', 'committeeMemberships'])->find($this->detailUserId)
            : null;

        return view('livewire.admin.users.index', [
            'users' => $users,
            'staffRoles' => RoleModel::query()
                ->where('is_active', true)
                ->withCount('permissions')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'filterRoles' => RoleModel::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'userTypes' => [
                UserType::Internal->value => UserType::Internal->label(),
                UserType::External->value => UserType::External->label(),
            ],
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'periods' => AdmissionPeriod::query()->orderByDesc('registration_start')->get(),
            'waves' => AdmissionWave::query()->orderBy('name')->get(),
            'programs' => StudyProgram::query()->orderBy('name')->get(),
            'detailUser' => $detailUser,
        ]);
    }
}
