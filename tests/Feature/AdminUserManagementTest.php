<?php

use App\Enums\ApplicationStatus;
use App\Enums\UserType;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

/**
 * Create an additional academic year without activating it.
 */
function usersTestYear(string $name): AcademicYear
{
    return AcademicYear::create([
        'name' => $name,
        'starts_on' => now()->subYears(2),
        'ends_on' => now()->subYear(),
        'is_active' => false,
    ]);
}

/**
 * Create an admission period that belongs to the given academic year.
 */
function usersTestPeriod(AcademicYear $year, string $name, string $slug): AdmissionPeriod
{
    return AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => $name,
        'slug' => $slug,
        'registration_start' => now()->subMonth(),
        'registration_end' => now()->addMonth(),
        'is_active' => false,
    ]);
}

/**
 * Attach an application to a user for the given admission period.
 */
function usersTestApplication(User $user, AdmissionPeriod $period): Application
{
    $application = new Application([
        'admission_period_id' => $period->id,
        'admission_path_id' => AdmissionPath::active()->firstOrFail()->id,
        'study_program_choice_1_id' => StudyProgram::active()->firstOrFail()->id,
    ]);

    $application->forceFill([
        'user_id' => $user->id,
        'status' => ApplicationStatus::Draft,
    ])->save();

    return $application;
}

test('user management mengikuti tahun akademik aktif dan menyembunyikan pendaftar tahun lain', function () {
    $currentYear = AcademicYear::active();
    $currentPeriod = AdmissionPeriod::current();

    $previousYear = usersTestYear('2024/2025');
    $previousPeriod = usersTestPeriod($previousYear, 'PMB 2024/2025', 'pmb-2024-2025');

    $currentApplicant = makeCamaba(['name' => 'Camaba Tahun Aktif', 'email' => 'aktif@example.test']);
    usersTestApplication($currentApplicant, $currentPeriod);

    $previousApplicant = makeCamaba(['name' => 'Camaba Tahun Lama', 'email' => 'lama@example.test']);
    usersTestApplication($previousApplicant, $previousPeriod);

    $withoutApplication = makeCamaba(['name' => 'Camaba Tanpa Pendaftaran', 'email' => 'tanpa@example.test']);
    $staff = makeUser('akademik', ['name' => 'Staf Akademik', 'email' => 'staf@example.test']);

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(UsersIndex::class)
        ->assertSet('academic_year', (string) $currentYear->id)
        ->assertSee('Camaba Tahun Aktif')
        ->assertSee('Staf Akademik')
        ->assertDontSee('Camaba Tahun Lama')
        ->assertDontSee('Camaba Tanpa Pendaftaran');

    $emails = collect($component->viewData('users')->items())->pluck('email');

    expect($emails)->toContain($currentApplicant->email)
        ->and($emails)->toContain($staff->email)
        ->and($emails)->not->toContain($previousApplicant->email)
        ->and($emails)->not->toContain($withoutApplication->email)
        ->and($currentApplicant->fresh()->user_type)->toBe(UserType::Camaba)
        ->and($staff->fresh()->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'penguji_ujian_tulis', 'verifikator_berkas']);
});

test('memilih tahun akademik sebelumnya menampilkan riwayat tanpa menggandakan akun', function () {
    $currentYear = AcademicYear::active();
    $currentPeriod = AdmissionPeriod::current();

    $previousYear = usersTestYear('2024/2025');
    $previousPeriod = usersTestPeriod($previousYear, 'PMB 2024/2025', 'pmb-2024-2025');
    $secondCurrentPeriod = usersTestPeriod($currentYear, 'PMB Gelombang 2', 'pmb-gelombang-2');

    $currentApplicant = makeCamaba(['name' => 'Camaba Tahun Aktif', 'email' => 'aktif@example.test']);
    usersTestApplication($currentApplicant, $currentPeriod);
    // Dua pendaftaran pada tahun akademik yang sama harus tetap satu baris.
    usersTestApplication($currentApplicant, $secondCurrentPeriod);

    $previousApplicant = makeCamaba(['name' => 'Camaba Tahun Lama', 'email' => 'lama@example.test']);
    usersTestApplication($previousApplicant, $previousPeriod);

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(UsersIndex::class)
        ->assertSet('academic_year', (string) $currentYear->id);

    $currentRows = collect($component->viewData('users')->items());

    expect($currentRows->where('email', $currentApplicant->email))->toHaveCount(1)
        ->and($currentRows->pluck('email'))->not->toContain($previousApplicant->email);

    $component->set('academic_year', (string) $previousYear->id)
        ->assertSee('Camaba Tahun Lama')
        ->assertDontSee('Camaba Tahun Aktif');

    $previousRows = collect($component->viewData('users')->items());

    expect($previousRows->pluck('email'))->toContain($previousApplicant->email)
        ->and($previousRows->pluck('email'))->not->toContain($currentApplicant->email);
});

test('pilihan semua tahun akademik tetap menampilkan akun tanpa pendaftaran', function () {
    $currentPeriod = AdmissionPeriod::current();
    $previousYear = usersTestYear('2024/2025');
    $previousPeriod = usersTestPeriod($previousYear, 'PMB 2024/2025', 'pmb-2024-2025');

    $currentApplicant = makeCamaba(['name' => 'Camaba Tahun Aktif', 'email' => 'aktif@example.test']);
    usersTestApplication($currentApplicant, $currentPeriod);

    $previousApplicant = makeCamaba(['name' => 'Camaba Tahun Lama', 'email' => 'lama@example.test']);
    usersTestApplication($previousApplicant, $previousPeriod);

    $withoutApplication = makeCamaba(['name' => 'Camaba Tanpa Pendaftaran', 'email' => 'tanpa@example.test']);

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(UsersIndex::class)
        ->set('academic_year', '')
        ->assertSee('Camaba Tahun Aktif')
        ->assertSee('Camaba Tahun Lama')
        ->assertSee('Camaba Tanpa Pendaftaran');

    $emails = collect($component->viewData('users')->items())->pluck('email');

    expect($emails)->toContain($currentApplicant->email)
        ->and($emails)->toContain($previousApplicant->email)
        ->and($emails)->toContain($withoutApplication->email)
        ->and(User::find($withoutApplication->id))->not->toBeNull();
});

test('pencarian dan pagination memakai cakupan tahun akademik yang sama', function () {
    $currentPeriod = AdmissionPeriod::current();
    $previousYear = usersTestYear('2024/2025');
    $previousPeriod = usersTestPeriod($previousYear, 'PMB 2024/2025', 'pmb-2024-2025');

    $previousApplicant = makeCamaba(['name' => 'Pendaftar Lama', 'email' => 'lama@example.test']);
    usersTestApplication($previousApplicant, $previousPeriod);

    foreach (range(1, 16) as $index) {
        $applicant = makeCamaba([
            'name' => 'Pendaftar Aktif '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            'email' => 'aktif'.$index.'@example.test',
        ]);
        usersTestApplication($applicant, $currentPeriod);
    }

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(UsersIndex::class);

    $staffCount = User::query()->where('user_type', '!=', UserType::Camaba->value)->count();
    $firstPage = $component->viewData('users');

    expect($firstPage->total())->toBe($staffCount + 16)
        ->and($firstPage->count())->toBe(15)
        ->and(collect($firstPage->items())->pluck('email'))->not->toContain($previousApplicant->email);

    $component->call('gotoPage', 2);

    $secondPage = $component->viewData('users');

    expect($secondPage->currentPage())->toBe(2)
        ->and($secondPage->count())->toBe(($staffCount + 16) - 15)
        ->and(collect($secondPage->items())->pluck('email'))->not->toContain($previousApplicant->email);

    $component->set('search', 'Pendaftar Lama')
        ->assertDontSee('Pendaftar Lama');

    $component->set('academic_year', (string) $previousYear->id)
        ->set('search', 'Pendaftar Lama')
        ->assertSee('Pendaftar Lama');
});

test('administrator dapat membuat petugas baru beserta role dan cakupan data', function () {
    $this->actingAs(makeUser('admin'));

    Livewire::test(UsersIndex::class)
        ->call('create')
        ->assertSee('Tambah Petugas')
        ->assertDontSee('Peran Lama')
        ->set('form.name', 'Petugas Baru')
        ->set('form.email', 'petugas.baru@example.test')
        ->set('form.nomor_hp', '081234567890')
        ->set('form.user_type', UserType::Internal->value)
        ->set('form.roles', ['operator_pmb'])
        ->set('form.scopes', ['all'])
        ->set('form.password', 'rahasia123')
        ->set('form.password_confirmation', 'rahasia123')
        ->call('save')
        ->assertHasNoErrors();

    $user = User::where('email', 'petugas.baru@example.test')->firstOrFail();

    expect($user->user_type)->toBe(UserType::Internal)
        ->and($user->is_active)->toBeTrue()
        ->and($user->getRoleNames()->sort()->values()->all())->toBe(['operator_pmb'])
        ->and($user->hasAllDataScope())->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'access.user_created',
        'subject_id' => $user->id,
    ]);
});

test('validasi tambah petugas memakai pesan bahasa Indonesia', function () {
    $this->actingAs(makeUser('admin'));

    Livewire::test(UsersIndex::class)
        ->call('create')
        ->set('form.name', '')
        ->set('form.email', '')
        ->set('form.roles', [])
        ->set('form.scopes', [])
        ->set('form.password', '')
        ->call('save')
        ->assertHasErrors(['form.name', 'form.email', 'form.roles', 'form.scopes', 'form.password'])
        ->assertSee('Nama lengkap wajib diisi.')
        ->assertSee('Pilih minimal satu role untuk petugas.')
        ->assertSee('Pilih minimal satu cakupan data.');
});
