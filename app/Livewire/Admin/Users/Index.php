<?php

namespace App\Livewire\Admin\Users;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\User;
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

    public function mount(): void
    {
        Gate::authorize('users.manage');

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
        Gate::authorize('users.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('users.manage');

        $this->form['email'] = Str::lower(trim((string) $this->form['email']));
        $this->form['nomor_hp'] = preg_replace('/\D+/', '', (string) $this->form['nomor_hp']) ?? '';

        $validated = $this->validate([
            'form.name' => ['required', 'string', 'min:3', 'max:255'],
            'form.email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'form.nomor_hp' => ['nullable', 'string', 'regex:/^0[0-9]{9,14}$/'],
            'form.role' => ['required', Rule::in([Role::Admin->value, Role::Akademik->value, Role::Keuangan->value])],
            'form.password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'form.nomor_hp.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
            'form.email.unique' => 'Email sudah terdaftar.',
        ]);

        $user = new User([
            'name' => $validated['form']['name'],
            'email' => $validated['form']['email'],
            'nomor_hp' => $validated['form']['nomor_hp'] ?: null,
            'password' => Hash::make($validated['form']['password']),
        ]);
        $user->forceFill([
            'role' => Role::from($validated['form']['role']),
            'is_active' => true,
            'email_verified_at' => now(),
        ])->save();

        session()->flash('status', 'Akun petugas berhasil dibuat.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('users.manage');

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            $this->addError('action', 'Anda tidak dapat menonaktifkan akun sendiri.');

            return;
        }

        if ($user->role === Role::Admin && $user->is_active && User::where('role', Role::Admin->value)->where('is_active', true)->count() <= 1) {
            $this->addError('action', 'Minimal harus ada satu administrator aktif.');

            return;
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        session()->flash('status', 'Status akun '.$user->name.' diperbarui.');
    }

    public function updateRole(int $id, string $role): void
    {
        Gate::authorize('users.manage');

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

        if ($user->role === Role::Admin && $newRole !== Role::Admin && User::where('role', Role::Admin->value)->count() <= 1) {
            $this->addError('action', 'Minimal harus ada satu administrator.');

            return;
        }

        $user->forceFill(['role' => $newRole])->save();

        session()->flash('status', 'Peran akun '.$user->name.' diperbarui.');
    }

    public function sendResetLink(int $id): void
    {
        Gate::authorize('users.manage');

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
            'password' => '',
            'password_confirmation' => '',
        ];
        $this->resetErrorBag();
    }

    public function render()
    {
        $academicYearId = $this->academic_year !== '' ? (int) $this->academic_year : null;

        $users = User::query()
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
            'roles' => collect(Role::options())->except(Role::Camaba->value)->all(),
            'academicYears' => AcademicYear::query()->orderByDesc('starts_on')->get(),
        ]);
    }
}
