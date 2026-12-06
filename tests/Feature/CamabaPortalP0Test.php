<?php

use App\Enums\ApplicationStatus;
use App\Livewire\Camaba\Documents;
use App\Livewire\Camaba\Wizard;
use App\Models\ApplicantEducation;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P0 regression coverage for the approved Camaba portal UX corrections:
 * entry point, needs_revision editing, wizard resume position, unsaved
 * change handling, and post-submission feedback. No lifecycle, payment,
 * document, or submission rule is changed by these tests' subject matter.
 */

function p0WilayahChain(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
}

/** @return array<string, mixed> */
function p0ValidProfile(int $offset = 0): array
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

/** @return array<string, mixed> */
function p0ValidEducation(): array
{
    return [
        'school_name' => 'SMA Negeri 1 Tambolaka',
        'school_type' => 'SMA',
        'graduation_year' => 2024,
        'school_address' => 'Jl. Pendidikan, Tambolaka',
    ];
}

/** @return array<string, mixed> */
function p0ValidFamily(): array
{
    return [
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
    ];
}

/**
 * Submitted application that the committee sent back for revision.
 *
 * @return array{0: \App\Models\User, 1: \App\Models\User, 2: Application, 3: \App\Models\DocumentRequirement}
 */
function p0MakeRevisionApplication(): array
{
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = app(ApplicationService::class)->submit($application);

    $document = $application->documents()->firstOrFail();
    app(DocumentService::class)->reject($document, $admin, 'Perlu diperbaiki.');

    return [$camaba, $admin, $application->fresh(), $document->fresh()->requirement];
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    p0WilayahChain();
});

// 1. Opening the dashboard must not create an application.
test('new account opening the dashboard does not create an application', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.dashboard'))->assertOk();

    expect(Application::where('user_id', $camaba->id)->count())->toBe(0);
});

// 2. The primary CTA for a new account goes to Mulai Pendaftaran.
test('new account primary CTA points to Mulai Pendaftaran', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Mulai Pendaftaran')
        ->assertSee(route('camaba.mulai'))
        ->assertDontSee('Mulai Mengisi Formulir');
});

// 2b. The Mulai page explains period, wave, choices, and invoice issuance.
test('mulai page explains that confirming choices issues the invoice', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.mulai'))
        ->assertOk()
        ->assertSee('Periode pendaftaran ditampilkan otomatis')
        ->assertSee('gelombang (opsional)')
        ->assertSee('setelah Anda mengonfirmasi pilihan, tagihan biaya pendaftaran diterbitkan');
});

// 3. Starting registration creates exactly one correct draft.
test('starting registration creates one draft without preset choices', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.mulai'))->assertOk();

    $application = Application::where('user_id', $camaba->id)->sole();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->admission_path_id)->toBeNull()
        ->and($application->study_program_choice_1_id)->toBeNull()
        ->and($application->admission_period_id)->not->toBeNull();
});

// 4. Deep-linking straight to the form never duplicates the application.
test('deep link to the form does not create duplicate applications', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.formulir'))->assertOk();
    $this->get(route('camaba.formulir'))->assertOk();
    $this->get(route('camaba.mulai'))->assertOk();

    expect(Application::where('user_id', $camaba->id)->count())->toBe(1);
});

// 5. A draft applicant can edit the form.
test('draft applicant can edit and save the form', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('readOnly', false)
        ->set('nik', '1234567890123456')
        ->set('birth_place', 'Tambolaka')
        ->set('birth_day', '20')
        ->set('birth_month', '05')
        ->set('birth_year', '2005')
        ->set('gender', 'L')
        ->set('religion', 'Katolik')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Karya Kasih No. 5, Tambolaka')
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->set('postal_code', '87254')
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    expect($camaba->fresh()->profile?->nik)->toBe('1234567890123456');
});

// 6. An applicant returned for revision can edit the form; the status is
//    not changed by editing, and the validated correction reaches the
//    snapshot the committee re-reviews.
test('needs revision applicant can edit the form without changing status', function () {
    Storage::fake('local');
    [$camaba, , $application] = p0MakeRevisionApplication();
    $this->actingAs($camaba);

    expect($application->status)->toBe(ApplicationStatus::NeedsRevision);

    Livewire::test(Wizard::class)
        ->assertSet('readOnly', false)
        ->set('school_name', 'SMA Negeri 2 Tambolaka')
        ->call('saveEducation')
        ->assertHasNoErrors();

    $application = $application->fresh();

    expect($application->status)->toBe(ApplicationStatus::NeedsRevision)
        ->and($camaba->fresh()->education?->school_name)->toBe('SMA Negeri 2 Tambolaka')
        ->and($application->snapshotEducation?->school_name)->toBe('SMA Negeri 2 Tambolaka');
});

// 7. Non-editable statuses stay locked.
test('non editable statuses remain locked in the wizard', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = app(ApplicationService::class)->submit($application);

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('readOnly', true)
        ->set('school_name', 'Sekolah yang Tidak Boleh Tersimpan')
        ->call('saveEducation')
        ->assertHasErrors('form');

    expect($camaba->fresh()->education?->school_name)->toBe('SMA Negeri 1 Tambolaka');

    $application->forceFill(['status' => ApplicationStatus::Accepted])->save();

    Livewire::test(Wizard::class)
        ->assertSet('readOnly', true);
});

// 8. Resubmission still goes through the existing submit mechanism.
test('revision resubmission uses the existing submit mechanism', function () {
    Storage::fake('local');
    [$camaba, , $application, $requirement] = p0MakeRevisionApplication();
    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->set('school_name', 'SMA Negeri 2 Tambolaka')
        ->call('saveEducation')
        ->assertHasNoErrors();

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);

    $extension = $requirement->extensions()[0];
    $mime = match ($extension) {
        'pdf' => 'application/pdf',
        'jpg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        default => 'application/octet-stream',
    };

    app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('revisi.'.$extension, 100, $mime),
    );

    $resubmitted = app(ApplicationService::class)->submit($application->fresh());

    expect($resubmitted->status)->toBe(ApplicationStatus::Submitted)
        ->and($resubmitted->snapshotEducation?->school_name)->toBe('SMA Negeri 2 Tambolaka');
});

// 9. The wizard resumes at the first step whose saved data is invalid or
//    missing; merely filled (but invalid) data does not count as complete.
test('wizard resumes at the first incomplete step', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, p0ValidProfile());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 2);

    // Saved but invalid data (bad phone format) must return to step 1.
    $other = makeCamaba();
    $otherApplication = app(ApplicationService::class)->draftFor($other);
    ApplicantProfile::create(array_merge(p0ValidProfile(1), [
        'user_id' => $other->id,
        'phone' => '123',
    ]));

    $this->actingAs($other);

    Livewire::test(Wizard::class)
        ->assertSet('step', 1);

    expect($otherApplication->fresh()->profileComplete())->toBeTrue();
});

// 10. When every step is validly saved, the wizard opens at the summary.
test('wizard opens at the summary when all steps are complete', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    $service = app(ApplicationService::class);
    $service->saveProfile($application, p0ValidProfile());
    $service->saveEducation($application, p0ValidEducation());
    $service->saveFamily($application, p0ValidFamily());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 4)
        ->assertSee('Ringkasan Pendaftaran');
});

// 11. Previously saved data is intact when the applicant returns.
test('saved wizard data is retained when the applicant returns', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    $service = app(ApplicationService::class);
    $service->saveProfile($application, p0ValidProfile());
    $service->saveEducation($application, p0ValidEducation());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 3)
        ->assertSet('nik', p0ValidProfile()['nik'])
        ->assertSet('school_name', 'SMA Negeri 1 Tambolaka')
        ->assertSet('graduation_year', '2024');
});

// 12a. Leaving a step with valid unsaved changes persists them through the
//      validated save path instead of discarding them.
test('navigating away persists valid unsaved step changes', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, p0ValidProfile());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 2)
        ->set('school_name', 'SMA Negeri 1 Tambolaka')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('goTo', 1)
        ->assertHasNoErrors()
        ->assertSet('step', 1);

    expect(ApplicantEducation::where('user_id', $camaba->id)->value('school_name'))
        ->toBe('SMA Negeri 1 Tambolaka');
});

// 12b. Leaving a step with invalid unsaved changes keeps the applicant on
//      the step with errors shown; nothing is saved partially.
test('navigating away with invalid unsaved changes stays and shows errors', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, p0ValidProfile());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 2)
        ->set('school_name', 'AB')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('goTo', 1)
        ->assertHasErrors('school_name')
        ->assertSet('step', 2);

    expect(ApplicantEducation::where('user_id', $camaba->id)->count())->toBe(0);
});

// 12c. Untouched steps can still be left freely for manual review.
test('wizard manual navigation remains free when nothing was typed', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    $service = app(ApplicationService::class);
    $service->saveProfile($application, p0ValidProfile());
    $service->saveEducation($application, p0ValidEducation());

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 3)
        ->call('goTo', 1)
        ->assertHasNoErrors()
        ->assertSet('step', 1)
        ->call('goTo', 3)
        ->assertSet('step', 3);
});

// 13 + 14. Successful submission redirects to the dashboard with a waiting
//          confirmation and the actual status as next action.
test('successful submission redirects to the dashboard with waiting confirmation', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    $this->actingAs($camaba);

    Livewire::test(Documents::class)
        ->call('submit')
        ->assertRedirect(route('camaba.dashboard'));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Submitted);

    $flash = session('status');

    expect($flash)->toContain('Pendaftaran berhasil diajukan')
        ->and($flash)->toContain('menunggu pemeriksaan panitia');

    $this->actingAs($camaba)
        ->withSession(['status' => $flash])
        ->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Pendaftaran berhasil diajukan')
        ->assertSee('Diajukan')
        ->assertSee('Menunggu proses verifikasi panitia')
        ->assertDontSee('Silakan lanjutkan pembayaran');
});

// 15. Blocked submission shows the same reasons as submissionBlockers().
test('blocked submission shows the same blockers as the backend', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    $expected = implode(' ', $application->fresh()->submissionBlockers());

    expect($expected)->not->toBe('');

    $this->actingAs($camaba);

    $component = Livewire::test(Documents::class)
        ->call('submit')
        ->assertHasErrors('submit');

    expect($component->instance()->getErrorBag()->first('submit'))->toBe($expected)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Draft);
});
