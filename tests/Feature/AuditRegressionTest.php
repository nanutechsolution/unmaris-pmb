<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Livewire\Admin\Master\ProgramManager;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Camaba\Wizard;
use App\Models\AcademicYear;
use App\Models\AdmissionFee;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ApplicationDataCorrection;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\ApplicationEducation;
use App\Models\ApplicationFamily;
use App\Models\ApplicationProfile;
use App\Models\DocumentRequirement;
use App\Models\PaymentMethod;
use App\Models\PaymentSubmission;
use App\Models\StatusHistory;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use App\Services\SnapshotBackfillService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('a newer open admission period creates a separate application', function () {
    $camaba = makeCamaba();
    $year = AcademicYear::firstOrFail();

    AdmissionPeriod::query()->update(['is_active' => false]);

    $older = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Lama',
        'slug' => 'pmb-lama',
        'registration_start' => now()->subDays(10),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    $current = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Sekarang',
        'slug' => 'pmb-sekarang',
        'registration_start' => now()->subDays(5),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    $service = app(ApplicationService::class);

    $first = $service->draftFor($camaba);
    expect($first->admission_period_id)->toBe($current->id);

    $newer = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Berikutnya',
        'slug' => 'pmb-berikutnya',
        'registration_start' => now()->subDay(),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    $second = $service->draftFor($camaba->fresh());

    expect($second->id)->not->toBe($first->id)
        ->and($second->admission_period_id)->toBe($newer->id)
        ->and(Application::where('user_id', $camaba->id)->count())->toBe(2)
        ->and($first->fresh()->admission_period_id)->toBe($current->id)
        ->and($first->fresh()->admission_period_id)->not->toBe($older->id);
});

test('a submitted application snapshot is frozen when the account profile changes', function () {
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = $service->submit($application);
    $application = $application->fresh();

    $snapshotProfileId = $application->snapshotProfile->id;
    $snapshotAddress = $application->profile->address;
    $snapshotSchool = $application->education->school_name;
    $snapshotFather = $application->family->father_name;
    $snapshotName = $application->applicantName();

    $camaba->profile->forceFill(['address' => 'Alamat baru setelah submit'])->save();
    $camaba->education->forceFill(['school_name' => 'SMA Baru Setelah Submit'])->save();
    $camaba->family->forceFill(['father_name' => 'Ayah Baru Setelah Submit'])->save();
    $camaba->forceFill(['name' => 'Nama Akun Baru'])->save();

    $fresh = $application->fresh();

    expect($fresh->profile->address)->toBe($snapshotAddress)
        ->and($fresh->education->school_name)->toBe($snapshotSchool)
        ->and($fresh->family->father_name)->toBe($snapshotFather)
        ->and($fresh->snapshotProfile->id)->toBe($snapshotProfileId)
        ->and($fresh->applicantName())->toBe($snapshotName)
        ->and($camaba->profile->fresh()->address)->toBe('Alamat baru setelah submit');
});

test('a new application draft reads the latest account profile', function () {
    $camaba = makeCamaba();
    $year = AcademicYear::firstOrFail();
    $path = AdmissionPath::active()->firstOrFail();

    $camaba->profile()->create([
        'nik' => '1111111111111111',
        'birth_place' => 'Tambolaka',
        'birth_date' => '2005-05-20',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081234567801',
        'address' => 'Alamat lama',
        'village' => 'Tambolaka',
        'district' => 'Kota Tambolaka',
        'regency' => 'Sumba Barat Daya',
        'province' => 'Nusa Tenggara Timur',
    ]);

    $next = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Periode Berikutnya',
        'slug' => 'pmb-periode-berikutnya',
        'registration_start' => now()->subDay(),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    AdmissionFee::create([
        'admission_period_id' => $next->id,
        'admission_path_id' => $path->id,
        'amount' => 200000,
        'is_active' => true,
    ]);

    $camaba->profile->forceFill(['address' => 'Alamat terbaru'])->save();

    $draft = app(ApplicationService::class)->draftFor($camaba->fresh());

    expect($draft->admission_period_id)->toBe($next->id)
        ->and($draft->status)->toBe(ApplicationStatus::Draft)
        ->and($draft->profile->address)->toBe('Alamat terbaru');
});

test('each application keeps its own isolated snapshot', function () {
    $camaba = makeCamaba();
    $year = AcademicYear::firstOrFail();
    $path = AdmissionPath::active()->firstOrFail();
    $service = app(ApplicationService::class);

    $first = $service->draftFor($camaba);
    completeApplicantData($first);
    attachRequiredDocuments($first);
    $first = $service->submit($first);

    $next = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Tahun Kedua',
        'slug' => 'pmb-tahun-kedua',
        'registration_start' => now()->subDay(),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    AdmissionFee::create([
        'admission_period_id' => $next->id,
        'admission_path_id' => $path->id,
        'amount' => 200000,
        'is_active' => true,
    ]);

    $camaba->profile->forceFill(['address' => 'Alamat untuk aplikasi kedua'])->save();
    $camaba->education->forceFill(['school_name' => 'SMA Untuk Aplikasi Kedua'])->save();
    $camaba->family->forceFill(['father_name' => 'Ayah Untuk Aplikasi Kedua'])->save();

    $second = $service->draftFor($camaba->fresh());
    completeApplicantData($second, 1);
    $camaba->profile()->update(['address' => 'Alamat untuk aplikasi kedua']);
    $camaba->education()->update(['school_name' => 'SMA Untuk Aplikasi Kedua']);
    $camaba->family()->update(['father_name' => 'Ayah Untuk Aplikasi Kedua']);
    attachRequiredDocuments($second);
    $second = $service->submit($second);

    expect($first->fresh()->profile->address)->toBe('Jl. Karya Kasih No. 5, Tambolaka')
        ->and($first->fresh()->education->school_name)->toBe('SMA Negeri 1 Tambolaka')
        ->and($second->profile->address)->toBe('Alamat untuk aplikasi kedua')
        ->and($second->education->school_name)->toBe('SMA Untuk Aplikasi Kedua')
        ->and($first->id)->not->toBe($second->id);
});

test('backfill creates snapshots and versions once and can be rerun safely', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    $payment = $application->payment;

    // Simulate legacy data that predates snapshot/version tables.
    ApplicationProfile::where('application_id', $application->id)->delete();
    ApplicationEducation::where('application_id', $application->id)->delete();
    ApplicationFamily::where('application_id', $application->id)->delete();
    PaymentSubmission::where('application_id', $application->id)->delete();
    $payment->forceFill(['active_submission_id' => null])->save();
    ApplicationDocumentVersion::where('application_id', $application->id)->delete();
    ApplicationDocument::where('application_id', $application->id)->update(['active_version_id' => null]);

    $requiredDocumentCount = ApplicationDocument::where('application_id', $application->id)->count();
    $backfill = app(SnapshotBackfillService::class);

    $backfill->run();

    expect(ApplicationProfile::where('application_id', $application->id)->count())->toBe(1)
        ->and(ApplicationEducation::where('application_id', $application->id)->count())->toBe(1)
        ->and(ApplicationFamily::where('application_id', $application->id)->count())->toBe(1)
        ->and(PaymentSubmission::where('application_id', $application->id)->count())->toBe(1)
        ->and(ApplicationDocumentVersion::where('application_id', $application->id)->count())->toBe($requiredDocumentCount)
        ->and(ApplicationProfile::where('application_id', $application->id)->first()->nik)
        ->toBe($camaba->profile->nik);

    $backfill->run();

    expect(ApplicationProfile::where('application_id', $application->id)->count())->toBe(1)
        ->and(PaymentSubmission::where('application_id', $application->id)->count())->toBe(1)
        ->and(ApplicationDocumentVersion::where('application_id', $application->id)->count())->toBe($requiredDocumentCount);
});

test('withdrawn applications cannot upload payment proof or documents', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = $service->submit($application);

    $service->withdraw($application);

    $application = $application->fresh();
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    expect($application->status)->toBe(ApplicationStatus::Withdrawn)
        ->and($application->nextAction()['route'])->toBe('camaba.dashboard')
        ->and($application->nextAction()['label'])->not->toContain('pembayaran');

    $method = PaymentMethod::active()->firstOrFail();

    expect(fn () => app(PaymentService::class)->uploadProof(
        $application,
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(DocumentService::class)->upload(
        $application,
        $requirement,
        UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);
});

test('a rejected payment can be corrected without deleting the previous submission', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    $payment = $application->payment;
    $oldProofPath = $payment->proof_path;

    Storage::disk('local')->put($oldProofPath, 'bukti-lama');

    app(PaymentService::class)->reject($payment, $admin, 'Nominal tidak sesuai.');

    $rejected = PaymentSubmission::where('application_id', $application->id)
        ->where('version_number', 1)
        ->firstOrFail();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($rejected->status)->toBe(PaymentStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe('Nominal tidak sesuai.')
        ->and($rejected->verified_by)->toBe($admin->id)
        ->and($rejected->verified_at)->not->toBeNull();

    $this->actingAs($camaba);
    $method = PaymentMethod::active()->firstOrFail();

    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti-baru.pdf', 100, 'application/pdf'),
    );

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->rejection_reason)->toBeNull()
        ->and(PaymentSubmission::where('application_id', $application->id)->count())->toBe(2)
        ->and(PaymentSubmission::where('payment_id', $payment->id)->where('version_number', 2)->exists())->toBeTrue()
        ->and(StatusHistory::where('payment_id', $payment->id)
            ->where('to_status', 'rejected')
            ->where('notes', 'Nominal tidak sesuai.')
            ->exists())->toBeTrue();

    Storage::disk('local')->assertExists($oldProofPath);
    Storage::disk('local')->assertExists($payment->proof_path);
});

test('payment rejection stores the reason and the verifying officer', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);

    Storage::disk('local')->put($application->payment->proof_path, 'bukti');

    app(PaymentService::class)->reject($application->payment, $admin, 'Tanggal transfer tidak terbaca.');

    $submission = PaymentSubmission::where('payment_id', $application->payment->id)->firstOrFail();

    expect($submission->status)->toBe(PaymentStatus::Rejected)
        ->and($submission->rejection_reason)->toBe('Tanggal transfer tidak terbaca.')
        ->and($submission->verified_by)->toBe($admin->id)
        ->and($submission->verified_at)->not->toBeNull();
});

test('a verified payment cannot be overwritten and correction requires an audited reason', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);
    $payment = $application->payment;
    $method = PaymentMethod::active()->firstOrFail();

    Storage::disk('local')->put($payment->proof_path, 'bukti');

    app(PaymentService::class)->verify($payment, $admin);

    expect(fn () => app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(PaymentService::class)->correctVerified($payment->fresh(), $admin, [], 'Tanpa perubahan'))
        ->toThrow(RuntimeException::class);

    expect(fn () => app(PaymentService::class)->correctVerified($payment->fresh(), $admin, ['paid_at' => now()->toDateString()], '   '))
        ->toThrow(RuntimeException::class);

    app(PaymentService::class)->correctVerified(
        $payment->fresh(),
        $admin,
        ['paid_at' => now()->subDay()->toDateString(), 'notes' => 'Koreksi tanggal sesuai mutasi.'],
        'Tanggal transfer dikoreksi berdasarkan mutasi bank.',
    );

    expect($payment->fresh()->activeSubmission->notes)->toBe('Koreksi tanggal sesuai mutasi.')
        ->and(\App\Models\ActivityLog::where('action', 'payment.corrected')->exists())->toBeTrue();
});

test('re-uploading a rejected document creates a new version and keeps submitted files', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');
    $legacyDocument = $application->documents()->where('document_requirement_id', $requirement->id)->firstOrFail();
    $legacyPath = $legacyDocument->file_path;
    Storage::disk('local')->put($legacyPath, 'berkas-lama');

    // Draft upload replaces the draft file in place and creates no version.
    $draft = app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('awal.pdf', 100, 'application/pdf'),
    );
    $draftPath = $draft->file_path;

    expect($draft->status)->toBe(DocumentStatus::Draft)
        ->and($draft->versionHistory()->count())->toBe(0)
        ->and($draftPath)->not->toBe($legacyPath);

    Storage::disk('local')->assertMissing($legacyPath);
    Storage::disk('local')->assertExists($draftPath);

    // Finalizing the application snapshots the draft as version 1.
    $application = $service->submit($application->fresh());
    $submitted = $application->documents()->where('document_requirement_id', $requirement->id)->firstOrFail();
    $submittedVersion = $submitted->versionHistory()->firstOrFail();

    expect($submitted->status)->toBe(DocumentStatus::Pending)
        ->and($submittedVersion->version_number)->toBe(1)
        ->and($submittedVersion->status)->toBe(DocumentStatus::Pending)
        ->and($submittedVersion->submitted_at)->not->toBeNull();

    app(DocumentService::class)->reject($submitted->fresh(), $admin, 'Hasil pindai tidak terbaca.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);

    $this->actingAs($camaba);

    // A revision stays a draft until the applicant resubmits.
    $revision = app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'),
    );
    $revisionVersion = $revision->activeVersion;

    expect($revision->status)->toBe(DocumentStatus::Draft)
        ->and($revisionVersion->version_number)->toBe(2)
        ->and($revisionVersion->status)->toBe(DocumentStatus::Draft)
        ->and($revisionVersion->submitted_at)->toBeNull();

    // The rejected submission version and its file are preserved.
    Storage::disk('local')->assertExists($draftPath);
    Storage::disk('local')->assertExists($revision->file_path);

    $resubmitted = $service->submit($application->fresh());
    $final = $resubmitted->documents()->where('document_requirement_id', $requirement->id)->firstOrFail();
    $versions = $final->versionHistory()->get();

    expect($final->status)->toBe(DocumentStatus::Pending)
        ->and($versions->count())->toBe(2)
        ->and($versions->firstWhere('version_number', 1)->status)->toBe(DocumentStatus::Rejected)
        ->and($versions->firstWhere('version_number', 2)->status)->toBe(DocumentStatus::Pending)
        ->and($versions->firstWhere('version_number', 2)->submitted_at)->not->toBeNull();

    Storage::disk('local')->assertExists($draftPath);
    Storage::disk('local')->assertExists($final->file_path);
});

test('document versions and payment submissions are downloadable only by authorized users', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $owner = makeCamaba();
    $other = makeCamaba();
    $keuangan = makeUser('keuangan');
    $application = makeSubmittedApplication($owner, $admin);

    Storage::disk('local')->put($application->payment->proof_path, 'bukti');
    $submission = app(PaymentService::class)->ensureLegacySubmission($application->payment);

    $document = $application->documents()->firstOrFail();
    Storage::disk('local')->put($document->file_path, 'berkas');
    $version = app(DocumentService::class)->ensureLegacyVersion($document);

    $this->actingAs($owner)->get(route('files.payment.submission', $submission))->assertOk();
    $this->actingAs($owner)->get(route('files.document.version', $version))->assertOk();

    $this->actingAs($other)->get(route('files.payment.submission', $submission))->assertForbidden();
    $this->actingAs($other)->get(route('files.document.version', $version))->assertForbidden();

    $this->actingAs($keuangan)->get(route('files.payment.submission', $submission))->assertOk();
    $this->actingAs($admin)->get(route('files.document.version', $version))->assertOk();
});

test('admin can correct a frozen snapshot with an audited reason', function () {
    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);
    $originalAddress = $application->profile->address;

    $correction = app(ApplicationService::class)->correctSnapshot(
        $application,
        'profile',
        ['address' => 'Alamat hasil koreksi resmi'],
        $admin,
        'Disesuaikan dengan KTP terbaru.',
    );

    expect($application->fresh()->profile->address)->toBe('Alamat hasil koreksi resmi')
        ->and($correction->before['address'])->toBe($originalAddress)
        ->and($correction->after['address'])->toBe('Alamat hasil koreksi resmi')
        ->and($correction->actor_id)->toBe($admin->id)
        ->and(ApplicationDataCorrection::where('application_id', $application->id)->count())->toBe(1)
        ->and(\App\Models\ActivityLog::where('action', 'application.data_corrected')->exists())->toBeTrue();

    expect(fn () => app(ApplicationService::class)->correctSnapshot(
        $application->fresh(),
        'profile',
        ['address' => 'Lagi'],
        $admin,
        '   ',
    ))->toThrow(RuntimeException::class);
});

test('application status stays consistent after a payment or document revision', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    $payment = $application->payment;

    Storage::disk('local')->put($payment->proof_path, 'bukti');

    app(PaymentService::class)->reject($payment, $admin, 'Bukti tidak jelas.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);

    $this->actingAs($camaba);
    $method = PaymentMethod::active()->firstOrFail();

    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti-baru.pdf', 100, 'application/pdf'),
    );

    expect($application->fresh()->status)->toBe(ApplicationStatus::UnderReview);
});

test('a final rejected application cannot submit new payment or documents', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);

    Storage::disk('local')->put($application->payment->proof_path, 'bukti');
    app(PaymentService::class)->verify($application->payment, $admin);
    $application->refresh();

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Failed,
        40,
        40,
        'Tidak memenuhi ambang batas.',
        $admin,
    );

    $application->refresh();
    $requirement = $application->allDocumentRequirements()->first();
    $method = PaymentMethod::active()->firstOrFail();

    expect($application->status)->toBe(ApplicationStatus::Rejected);

    $this->actingAs($camaba);

    expect(fn () => app(PaymentService::class)->uploadProof(
        $application,
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);

    expect(fn () => app(DocumentService::class)->upload(
        $application,
        $requirement,
        UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);
});

test('an inactive study program cannot be selected in the application form', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $path = AdmissionPath::active()->firstOrFail();
    $program = StudyProgram::active()->firstOrFail();
    $program->forceFill(['is_active' => false])->save();

    Livewire::test(\App\Livewire\Camaba\Start::class)
        ->set('admission_path_id', $path->id)
        ->set('study_program_choice_1_id', $program->id)
        ->call('confirm')
        ->assertHasErrors('study_program_choice_1_id');
});

test('a study program used only as the accepted program cannot be deleted', function () {
    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);

    app(PaymentService::class)->verify($application->payment, $admin);
    $application->refresh();

    $accepted = StudyProgram::query()
        ->whereNotIn('id', array_filter([
            $application->study_program_choice_1_id,
            $application->study_program_choice_2_id,
        ]))
        ->firstOrFail();

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Diterima pada program studi pilihan panitia.',
        $admin,
        $accepted->id,
    );

    $this->actingAs($admin);

    Livewire::test(ProgramManager::class)
        ->call('delete', $accepted->id)
        ->assertHasErrors('delete');

    expect(StudyProgram::find($accepted->id))->not->toBeNull();
});

test('repeated seeding is idempotent, preserves deactivation, and creates no demo applicant', function () {
    $program = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();
    $program->forceFill(['is_active' => false])->save();

    $programCount = StudyProgram::count();
    $periodCount = AdmissionPeriod::count();

    app(DatabaseSeeder::class)->run();

    expect(StudyProgram::count())->toBe($programCount)
        ->and(AdmissionPeriod::count())->toBe($periodCount)
        ->and($program->fresh()->is_active)->toBeFalse()
        ->and(User::where('user_type', UserType::Camaba)->count())->toBe(0);
});

test('renaming a seeded program does not break repeated seeding', function () {
    $program = StudyProgram::where('code', 'teknik-informatika')->firstOrFail();
    $program->forceFill(['name' => 'Teknik Informatika Baru'])->save();

    app(DatabaseSeeder::class)->run();

    expect($program->fresh()->name)->toBe('Teknik Informatika Baru')
        ->and(StudyProgram::where('name', 'Teknik Informatika')->exists())->toBeFalse();
});

test('public requirements only include global and current-period documents', function () {
    $year = AcademicYear::firstOrFail();

    $other = AdmissionPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'PMB Periode Lain',
        'slug' => 'pmb-periode-lain',
        'registration_start' => now()->addYear(),
        'registration_end' => now()->addYear()->addMonth(),
        'is_active' => false,
    ]);

    DocumentRequirement::create([
        'admission_period_id' => $other->id,
        'code' => 'dokumen-periode-lain',
        'name' => 'Dokumen Periode Lain',
        'is_required' => true,
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 5120,
        'sort_order' => 99,
        'is_active' => true,
    ]);

    $this->get(route('public.requirements'))
        ->assertOk()
        ->assertDontSee('Dokumen Periode Lain')
        ->assertSee('Kartu Identitas (KTP)');
});

test('password reset requests do not reveal whether an email is registered', function () {
    Livewire::test(ForgotPassword::class)
        ->set('email', 'tidak-terdaftar@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSee('Jika email tersebut terdaftar');

    Livewire::test(ForgotPassword::class)
        ->set('email', 'tidak-terdaftar@example.com')
        ->call('sendResetLink')
        ->assertDontSee('Email tidak terdaftar');
});

test('sensitive password reset actions are rate limited', function () {
    for ($i = 0; $i < 5; $i++) {
        Livewire::test(ForgotPassword::class)
            ->set('email', 'rate-limit@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors();
    }

    Livewire::test(ForgotPassword::class)
        ->set('email', 'rate-limit@example.com')
        ->call('sendResetLink')
        ->assertHasErrors('email');
});

test('payment proof downloads are restricted to the owner and finance staff', function () {
    Storage::fake('local');

    $owner = makeCamaba();
    $other = makeCamaba();
    $admin = makeUser('admin');
    $keuangan = makeUser('keuangan');

    $application = makeSubmittedApplication($owner, $admin);
    $payment = $application->payment;

    Storage::disk('local')->put($payment->proof_path, 'bukti');

    $this->actingAs($owner)->get(route('files.payment', $payment))->assertOk();
    $this->actingAs($other)->get(route('files.payment', $payment))->assertForbidden();
    $this->actingAs($keuangan)->get(route('files.payment', $payment))->assertOk();
});
