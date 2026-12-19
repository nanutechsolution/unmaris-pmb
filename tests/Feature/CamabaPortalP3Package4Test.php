<?php

use App\Enums\ApplicationStatus;
use App\Livewire\Camaba\Wizard;
use App\Models\User;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P3 Paket 4 regression coverage: account-profile clarity (F-08) and the
 * complete read-only wizard summary after submission (F-14).
 */

function pk4WilayahChain(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
}

/** @return array<string, mixed> */
function pk4Profile(int $offset = 0): array
{
    return [
        'nik' => str_pad((string) (1000000000000000 + $offset), 16, '0', STR_PAD_LEFT),
        'nisn' => null,
        'birth_place' => 'Tambolaka',
        'birth_date' => '2005-05-20',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081234567890',
        'address' => 'Jl. Karya Kasih No. 5, Tambolaka',
        'village' => 'Tambolaka',
        'district' => 'Kota Tambolaka',
        'regency' => 'Kabupaten Sumba Barat Daya',
        'province' => 'Nusa Tenggara Timur',
        'postal_code' => '87254',
    ];
}

function pk4SaveAllSteps($application): void
{
    $service = app(ApplicationService::class);
    $service->saveProfile($application, pk4Profile());
    $service->saveEducation($application, [
        'school_name' => 'SMA Negeri 1 Tambolaka',
        'school_type' => 'SMA',
        'graduation_year' => 2024,
        'school_address' => 'Jl. Pendidikan, Tambolaka',
    ]);
    $service->saveFamily($application, [
        'father_name' => 'Bapak Contoh',
        'father_nik' => null,
        'father_status' => 'alive',
        'father_education' => 'SMA',
        'father_occupation' => 'Petani',
        'mother_name' => 'Ibu Contoh',
        'mother_nik' => null,
        'mother_status' => 'alive',
        'mother_education' => 'SMA',
        'mother_occupation' => 'Ibu Rumah Tangga',
        'guardian_name' => null,
        'guardian_relation' => null,
        'guardian_phone' => null,
        'guardian_occupation' => null,
    ]);
}

function pk4Submitted(User $camaba, int $offset = 0): \App\Models\Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return app(ApplicationService::class)->submit($application);
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

// 1 + 2. Camaba profile page uses the portal layout and explains account vs registration data.
test('camaba profile uses the portal layout and explains account versus registration data', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('profile'))
        ->assertOk()
        // Portal chrome (sidebar menu + layout title) instead of the public layout.
        ->assertSee('Mulai Pendaftaran')
        ->assertSee('Halaman ini mengelola akun Anda')
        ->assertSee('tidak otomatis mengubah data formulir pendaftaran')
        ->assertSee('Kembali ke Portal Camaba');
});

// 3. Staff profile uses the admin panel chrome and does not show the applicant-only WhatsApp card.
test('non camaba profile uses the admin panel layout without applicant WhatsApp verification', function () {
    $admin = makeUser('admin');
    $this->actingAs($admin);

    $this->get(route('profile'))
        ->assertOk()
        ->assertSee('Informasi Akun')
        ->assertSee('Ubah Kata Sandi')
        ->assertSee('Panel Admin')
        ->assertDontSee('Verifikasi WhatsApp')
        ->assertDontSee('tidak otomatis mengubah data formulir pendaftaran')
        ->assertDontSee('Kembali ke Portal Camaba')
        ->assertDontSee('Belum ada pendaftaran');
});

// 4. Renaming the account never overwrites the frozen snapshot name.
test('account rename does not overwrite the snapshot applicant name', function () {
    $camaba = makeCamaba();
    $originalName = $camaba->name;
    $application = pk4Submitted($camaba);

    expect($application->snapshotProfile?->full_name)->toBe($originalName);

    $camaba->forceFill(['name' => 'Nama Akun Berubah Total'])->save();

    $application = $application->fresh();

    expect($application->snapshotProfile?->full_name)->toBe($originalName)
        ->and($application->applicantName())->toBe($originalName);

    $this->actingAs($camaba->fresh());
    $this->get(route('camaba.formulir'))
        ->assertOk()
        ->assertSee($originalName);
});

// 5. For drafts (no snapshot yet) the wizard name follows the account, which is the current source then.
test('draft wizard name follows the current account source', function () {
    pk4WilayahChain();
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    pk4SaveAllSteps($application);

    $camaba->forceFill(['name' => 'Nama Draft Terbaru'])->save();

    expect($application->fresh()->applicantName())->toBe('Nama Draft Terbaru');

    $this->actingAs($camaba->fresh());
    Livewire::test(Wizard::class)
        ->assertSet('step', 4)
        ->assertSee('Nama Draft Terbaru');
});

// 6. NeedsRevision remains editable (P0 behavior preserved).
test('needs revision wizard remains editable', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pk4Submitted($camaba);

    app(DocumentService::class)->reject($application->documents()->firstOrFail(), $admin, 'Perlu diperbaiki.');

    $this->actingAs($camaba);
    Livewire::test(Wizard::class)
        ->assertSet('readOnly', false)
        ->set('school_name', 'SMA Negeri 2 Tambolaka')
        ->call('saveEducation')
        ->assertHasNoErrors();

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);
});

// 7 + 9. Submitted/under-review summaries are complete, locked, and explain the stepper.
test('submitted and under review wizard shows complete locked summary', function () {
    $camaba = makeCamaba();
    $application = pk4Submitted($camaba);

    foreach ([ApplicationStatus::Submitted, ApplicationStatus::UnderReview] as $status) {
        $application->forceFill(['status' => $status])->save();

        $this->actingAs($camaba);
        $this->get(route('camaba.formulir'))
            ->assertOk()
            ->assertSee('Formulir terkunci')
            ->assertSee('Indikator tahap')
            ->assertSee('tidak dapat diubah pada status ini')
            // Complete snapshot data across all four summary cards.
            ->assertSee('Katolik')
            ->assertSee('081234567890')
            ->assertSee('Laki-laki')
            ->assertSee('Jalur Masuk')
            ->assertSee('Gelombang')
            ->assertSee('Status Pembayaran')
            ->assertSee('Lunas');

        Livewire::test(Wizard::class)->assertSet('readOnly', true);
    }
});

// 8. Verified, accepted, and rejected applications stay read-only.
test('verified accepted and rejected wizard stays read only', function () {
    $camaba = makeCamaba();
    $application = pk4Submitted($camaba);
    $this->actingAs($camaba);

    foreach ([ApplicationStatus::Verified, ApplicationStatus::Accepted, ApplicationStatus::Rejected] as $status) {
        $application->forceFill(['status' => $status])->save();

        Livewire::test(Wizard::class)
            ->assertSet('readOnly', true)
            ->assertSee('Formulir terkunci');
    }
});

// 10. Submission/snapshot/lifecycle behavior is unchanged.
test('submission and snapshot behavior are unchanged', function () {
    $camaba = makeCamaba();
    $application = pk4Submitted($camaba);

    expect($application->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->snapshotProfile)->not->toBeNull()
        ->and($application->profileComplete())->toBeTrue()
        ->and($application->registration_number)->not->toBeNull();

    // Editing remains blocked by the service guard for submitted data.
    $this->actingAs($camaba);
    Livewire::test(Wizard::class)
        ->set('school_name', 'Tidak Boleh Tersimpan')
        ->call('saveEducation')
        ->assertHasErrors('form');

    expect($camaba->fresh()->education?->school_name)->toBe('SMA Negeri 1 Tambolaka');
});
