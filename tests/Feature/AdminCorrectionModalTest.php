<?php

use App\Livewire\Admin\Applications\Show;
use App\Models\ApplicationDataCorrection;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function correctionTestApplication($admin, $camaba): \App\Models\Application
{
    $application = makeSubmittedApplication($camaba, $admin);

    $application->snapshotProfile->forceFill([
        'full_name' => 'Nama Tersimpan',
        'email' => 'tersimpan@example.test',
        'nik' => '3201234567890001',
        'nisn' => '1234567890',
        'birth_place' => 'Tambolaka',
        'birth_date' => '2005-05-20',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081298765432',
        'address' => 'Jl. Kenangan No. 1, Tambolaka',
        'village' => 'Tambolaka',
        'district' => 'Kota Tambolaka',
        'regency' => 'Sumba Barat Daya',
        'province' => 'Nusa Tenggara Timur',
        'postal_code' => '87254',
    ])->save();

    $application->snapshotEducation->forceFill([
        'school_name' => 'SMK Negeri 1 Contoh',
        'school_type' => 'SMK',
        'graduation_year' => 2027,
        'school_address' => 'Jl. Pendidikan No. 9',
    ])->save();

    $application->snapshotFamily->forceFill([
        'father_name' => 'Ayah Tersimpan',
        'father_status' => 'alive',
        'father_nik' => '3201234567890002',
        'father_education' => 'SMA',
        'father_occupation' => 'Petani',
        'mother_name' => 'Ibu Tersimpan',
        'mother_status' => 'alive',
        'mother_nik' => '3201234567890003',
        'mother_education' => 'SMA',
        'mother_occupation' => 'Guru',
        'guardian_name' => 'Wali Tersimpan',
        'guardian_relation' => 'Paman',
        'guardian_phone' => '0812000111222',
        'guardian_occupation' => 'Wiraswasta',
    ])->save();

    return $application->fresh();
}

test('correction modal backdrop follows the standard admin overlay pattern', function () {
    $admin = makeUser('admin');
    $application = correctionTestApplication($admin, makeCamaba());
    $this->actingAs($admin);

    Livewire::test(Show::class, ['application' => $application])
        ->call('openCorrection', 'education')
        ->assertSee('bg-slate-900/60')
        ->assertSee('backdrop-blur-sm')
        ->assertSee('max-h-[92vh]')
        ->assertSee('wire:key="correction-modal"', false);
});

test('education correction modal loads existing snapshot values into the form', function () {
    $admin = makeUser('admin');
    $application = correctionTestApplication($admin, makeCamaba());
    $this->actingAs($admin);

    Livewire::test(Show::class, ['application' => $application])
        ->call('openCorrection', 'education')
        ->assertSet('showingCorrection', true)
        ->assertSet('correctionSection', 'education')
        ->assertSet('correctionForm.school_name', 'SMK Negeri 1 Contoh')
        ->assertSet('correctionForm.school_type', 'SMK')
        ->assertSet('correctionForm.graduation_year', 2027)
        ->assertSet('correctionForm.school_address', 'Jl. Pendidikan No. 9')
        ->assertSee('Koreksi Data Pendidikan')
        ->assertDontSee('Koreksi data Education')
        ->assertSee('value="SMK Negeri 1 Contoh"', false)
        ->assertSee('value="Jl. Pendidikan No. 9"', false);
});

test('profile correction modal loads existing snapshot values into the form', function () {
    $admin = makeUser('admin');
    $application = correctionTestApplication($admin, makeCamaba());
    $this->actingAs($admin);

    Livewire::test(Show::class, ['application' => $application])
        ->call('openCorrection', 'profile')
        ->assertSet('correctionForm.full_name', 'Nama Tersimpan')
        ->assertSet('correctionForm.email', 'tersimpan@example.test')
        ->assertSet('correctionForm.nik', '3201234567890001')
        ->assertSet('correctionForm.birth_date', '2005-05-20')
        ->assertSet('correctionForm.gender', 'L')
        ->assertSet('correctionForm.address', 'Jl. Kenangan No. 1, Tambolaka')
        ->assertSee('Koreksi Data Pribadi')
        ->assertSee('value="Nama Tersimpan"', false)
        ->assertSee('value="3201234567890001"', false);
});

test('family correction modal loads existing snapshot values into the form', function () {
    $admin = makeUser('admin');
    $application = correctionTestApplication($admin, makeCamaba());
    $this->actingAs($admin);

    Livewire::test(Show::class, ['application' => $application])
        ->call('openCorrection', 'family')
        ->assertSet('correctionForm.father_name', 'Ayah Tersimpan')
        ->assertSet('correctionForm.mother_name', 'Ibu Tersimpan')
        ->assertSet('correctionForm.guardian_name', 'Wali Tersimpan')
        ->assertSet('correctionForm.guardian_phone', '0812000111222')
        ->assertSee('Koreksi Data Keluarga')
        ->assertSee('value="Ayah Tersimpan"', false);
});

test('draft correction modal loads the same source data shown on the detail page', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startDraftFor($camaba);
    completeApplicantData($application);

    // The detail page reads the live applicant master for drafts (no
    // snapshot exists yet); the modal must load that same data.
    expect($application->fresh()->snapshotEducation)->toBeNull()
        ->and($application->fresh()->education->school_name)->toBe('SMA Negeri 1 Tambolaka');

    $this->actingAs($admin);

    Livewire::test(Show::class, ['application' => $application->fresh()])
        ->call('openCorrection', 'education')
        ->assertSet('correctionForm.school_name', 'SMA Negeri 1 Tambolaka')
        ->assertSet('correctionForm.school_type', 'SMA')
        ->assertSet('correctionForm.graduation_year', 2024)
        ->call('closeCorrection')
        ->call('openCorrection', 'profile')
        ->assertSet('correctionForm.full_name', $camaba->fresh()->name)
        ->assertSet('correctionForm.nik', '1000000000000000');
});

test('saving one corrected field preserves the others and writes an audit record', function () {
    $admin = makeUser('admin');
    $application = correctionTestApplication($admin, makeCamaba());
    $this->actingAs($admin);

    $component = Livewire::test(Show::class, ['application' => $application])
        ->call('openCorrection', 'education')
        ->set('correctionForm.school_name', 'SMK Negeri 1 Revisi')
        ->call('saveCorrection');

    // Reason is mandatory: nothing may be saved without it.
    $component->assertHasErrors('correctionReason');
    expect($application->fresh()->snapshotEducation->school_name)->toBe('SMK Negeri 1 Contoh')
        ->and(ApplicationDataCorrection::query()->where('application_id', $application->id)->count())->toBe(0);

    $component
        ->set('correctionReason', 'Perbaikan nama sekolah sesuai ijazah.')
        ->call('saveCorrection')
        ->assertHasNoErrors()
        ->assertSet('showingCorrection', false);

    $education = $application->fresh()->snapshotEducation;

    expect($education->school_name)->toBe('SMK Negeri 1 Revisi')
        ->and($education->school_type)->toBe('SMK')
        ->and($education->graduation_year)->toBe(2027)
        ->and($education->school_address)->toBe('Jl. Pendidikan No. 9');

    $correction = ApplicationDataCorrection::query()
        ->where('application_id', $application->id)
        ->latest('id')
        ->firstOrFail();

    expect($correction->section)->toBe('education')
        ->and($correction->reason)->toBe('Perbaikan nama sekolah sesuai ijazah.')
        ->and($correction->actor_id)->toBe($admin->id)
        ->and($correction->before['school_name'])->toBe('SMK Negeri 1 Contoh')
        ->and($correction->after['school_name'])->toBe('SMK Negeri 1 Revisi');

    // Reopening the modal shows the corrected existing values again.
    $component
        ->call('openCorrection', 'education')
        ->assertSet('correctionForm.school_name', 'SMK Negeri 1 Revisi')
        ->assertSet('correctionForm.school_type', 'SMK')
        ->assertSet('correctionForm.graduation_year', 2027);
});
