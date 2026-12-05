<?php

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Camaba\Documents;
use App\Livewire\Camaba\Payment;
use App\Livewire\Camaba\Wizard;
use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\PaymentMethod;
use App\Models\StudyProgram;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('applicant portal pages render', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    foreach (['camaba.dashboard', 'camaba.formulir', 'camaba.dokumen', 'camaba.pembayaran', 'camaba.hasil'] as $route) {
        $this->get(route($route))->assertOk();
    }
});

test('registration wizard saves each step', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    $path = AdmissionPath::active()->firstOrFail();
    $program = StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $secondProgram = StudyProgram::active()->whereKeyNot($program->id)->firstOrFail();
    $wave = \App\Models\AdmissionWave::where('is_active', true)->first();

    // Choices are confirmed at stage 2 before the wizard runs.
    $started = app(ApplicationService::class)->startDraftFor($camaba);
    app(ApplicationService::class)->saveChoices($started, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave?->id,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => $secondProgram->id,
    ]);

    Livewire::test(Wizard::class)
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
        ->assertSet('step', 2)
        ->set('school_name', 'SMA Negeri 1 Tambolaka')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('saveEducation')
        ->assertHasNoErrors()
        ->assertSet('step', 3)
        ->set('father_name', 'Bapak Contoh')
        ->set('father_education', 'SMA')
        ->set('father_occupation', 'Petani')
        ->set('mother_name', 'Ibu Contoh')
        ->set('mother_education', 'SMA')
        ->set('mother_occupation', 'Ibu Rumah Tangga')
        ->call('saveFamily')
        ->assertHasNoErrors()
        ->assertSet('step', 4)
        ->assertSee('Ringkasan Pendaftaran');

    $application = Application::where('user_id', $camaba->id)->firstOrFail();

    expect($application->profileComplete())->toBeTrue()
        ->and($application->educationComplete())->toBeTrue()
        ->and($application->familyComplete())->toBeTrue()
        ->and($application->study_program_choice_1_id)->toBe($program->id)
        ->and($application->study_program_choice_2_id)->toBe($secondProgram->id);
});

test('submission requires complete data and documents', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);

    expect(fn () => $service->submit($application))
        ->toThrow(RuntimeException::class);
});

test('complete application can be submitted and receives a number and invoice', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);

    completeApplicantData($application);
    attachRequiredDocuments($application);

    $application = $service->submit($application);

    expect($application->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->registration_number)->not->toBeNull()
        ->and($application->submitted_at)->not->toBeNull()
        ->and($application->payment)->not->toBeNull()
        ->and((float) $application->payment->amount)->toBe(200000.0)
        ->and($application->payment->status)->toBe(PaymentStatus::Verified);
});

test('applicant can upload a required document to private storage', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'))
        ->assertHasNoErrors();

    $document = ApplicationDocument::where('application_id', $application->id)
        ->where('document_requirement_id', $requirement->id)
        ->firstOrFail();

    expect($document->status->value)->toBe('draft')
        ->and($document->file_path)->not->toBeNull()
        ->and($document->versionHistory()->count())->toBe(0);

    Storage::disk('local')->assertExists($document->file_path);
});

test('document upload rejects a disallowed file format without creating a record', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'pas_foto');

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'))
        ->assertHasErrors('uploads.'.$requirement->id);

    expect(ApplicationDocument::where('application_id', $application->id)->count())->toBe(0);
});

test('applicant can upload payment proof before submission and submit after verification', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    // Simulate the not-yet-paid invoice of the new stage-3 flow.
    $application->fresh()->payment->forceFill([
        'status' => PaymentStatus::Unpaid,
        'proof_path' => null,
        'paid_at' => null,
        'verified_at' => null,
    ])->save();

    $method = PaymentMethod::active()->firstOrFail();

    Livewire::test(Payment::class)
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasNoErrors();

    $payment = $application->fresh()->payment;

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->proof_path)->not->toBeNull()
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Draft);

    Storage::disk('local')->assertExists($payment->proof_path);

    $admin = makeUser('admin');
    $this->actingAs($admin);
    app(PaymentService::class)->verify($payment->fresh(), $admin);

    $submitted = $service->submit($application->fresh());

    expect($submitted->status)->toBe(ApplicationStatus::Submitted)
        ->and($submitted->payment->status)->toBe(PaymentStatus::Verified);
});

test('applicant cannot upload another payment proof while the first is pending', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    $application->fresh()->payment->forceFill([
        'status' => PaymentStatus::Unpaid,
        'proof_path' => null,
        'paid_at' => null,
        'verified_at' => null,
    ])->save();

    $method = PaymentMethod::active()->firstOrFail();

    $component = Livewire::test(Payment::class)
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasNoErrors();

    $firstProof = $application->fresh()->payment->proof_path;

    $component
        ->set('proof', UploadedFile::fake()->create('bukti-kedua.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasErrors('proof');

    $payment = $application->fresh()->payment;

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->proof_path)->toBe($firstProof)
        ->and($payment->submissions()->count())->toBe(1);

    expect(fn () => app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti-ketiga.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);
});

test('payment page hides the upload form while waiting for verification', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);

    $this->actingAs($camaba);

    expect($application->payment->status)->toBe(PaymentStatus::Pending);

    Livewire::test(Payment::class)
        ->assertSee('Menunggu verifikasi')
        ->assertSee('tidak dapat mengunggah bukti baru')
        ->assertDontSee('Unggah Bukti Transfer');
});

test('applicant can upload a new proof after the previous one is rejected', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    $payment = $application->payment;

    Storage::disk('local')->put($payment->proof_path, 'bukti-lama');

    app(PaymentService::class)->reject($payment, $admin, 'Nominal tidak sesuai.');

    $this->actingAs($camaba);
    $method = PaymentMethod::active()->firstOrFail();

    Livewire::test(Payment::class)
        ->assertSee('Unggah Bukti Transfer')
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti-baru.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasNoErrors();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($payment->fresh()->submissions()->count())->toBe(2);
});

test('staff cannot access the applicant portal and applicants cannot access admin', function () {
    $this->actingAs(makeUser('admin'))
        ->get(route('camaba.dashboard'))
        ->assertForbidden();

    $this->actingAs(makeCamaba())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('private documents are only downloadable by the owner and authorized staff', function () {
    Storage::fake('local');

    $owner = makeCamaba();
    $other = makeCamaba();
    $admin = makeUser('admin');

    $this->actingAs($owner);
    $application = app(ApplicationService::class)->draftFor($owner);
    $application->forceFill(['status' => ApplicationStatus::Submitted, 'submitted_at' => now()])->save();
    $requirement = $application->allDocumentRequirements()->firstOrFail();

    Storage::disk('local')->put('pmb/documents/'.$application->id.'/berkas.pdf', 'contoh');

    $document = ApplicationDocument::create([
        'application_id' => $application->id,
        'document_requirement_id' => $requirement->id,
        'file_path' => 'pmb/documents/'.$application->id.'/berkas.pdf',
        'original_name' => 'berkas.pdf',
        'mime_type' => 'application/pdf',
        'size_kb' => 10,
        'status' => 'pending',
        'uploaded_at' => now(),
    ]);

    $this->actingAs($owner)->get(route('files.document', $document))->assertOk();
    $this->actingAs($other)->get(route('files.document', $document))->assertForbidden();
    $this->actingAs($admin)->get(route('files.document', $document))->assertOk();
});
