<?php

use App\Enums\ApplicationStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Livewire\Camaba\Wizard;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\ExamPlacementService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionFlowService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P3 Paket 2 regression coverage: wizard summary truthfulness (F-04),
 * per-field validation messages for optional fields (F-05), exam empty
 * states by application status (F-06), and cause-aware revision alerts
 * on the documents page (F-07).
 */

function pk2WilayahChain(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
}

/** @return array<string, mixed> */
function pk2Profile(int $offset = 0): array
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
function pk2Education(): array
{
    return [
        'school_name' => 'SMA Negeri 1 Tambolaka',
        'school_type' => 'SMA',
        'graduation_year' => 2024,
        'school_address' => 'Jl. Pendidikan, Tambolaka',
    ];
}

/** @return array<string, mixed> */
function pk2Family(): array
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

function pk2SaveAllSteps($application): void
{
    $service = app(ApplicationService::class);
    $service->saveProfile($application, pk2Profile());
    $service->saveEducation($application, pk2Education());
    $service->saveFamily($application, pk2Family());
}

function pk2Submitted(User $camaba, int $offset = 0): \App\Models\Application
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

// 1. The summary displays the actually saved path, wave, and programs.
test('wizard summary shows saved path wave and study programs', function () {
    pk2WilayahChain();
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    $path = AdmissionPath::active()->firstOrFail();
    $programA = StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $programB = StudyProgram::active()->whereKeyNot($programA->id)->orderBy('sort_order')->firstOrFail();
    $wave = AdmissionWave::create([
        'admission_period_id' => $application->admission_period_id,
        'name' => 'Gelombang Uji Paket 2',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addMonth()->toDateString(),
        'is_active' => true,
        'sort_order' => 99,
    ]);

    app(ApplicationService::class)->saveChoices($application->fresh(), [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave->id,
        'study_program_choice_1_id' => $programA->id,
        'study_program_choice_2_id' => $programB->id,
    ]);
    pk2SaveAllSteps($application);

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 4)
        ->assertSee($programA->name)
        ->assertSee('Jalur masuk: '.$path->name)
        ->assertSee('Gelombang: Gelombang Uji Paket 2')
        ->assertSee('Pilihan 2: '.$programB->name);
});

// 2. Genuinely missing choices are labelled honestly, never guessed.
test('wizard summary labels missing choices honestly', function () {
    pk2WilayahChain();
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    pk2SaveAllSteps($application);

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 4)
        ->assertSee('Belum dipilih')
        ->assertSee('Jalur masuk: Belum dipilih')
        ->assertSee('Gelombang: Belum dipilih')
        ->assertDontSee('> - <');
});

// 3 + 4. Optional-field errors surface on the exact field; empty stays optional.
test('optional field errors appear on their own field and empty stays optional', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

    // Empty optional school address is valid.
    $component = Livewire::test(Wizard::class)
        ->set('step', 2)
        ->set('school_name', 'SMA Negeri 1 Tambolaka')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->set('school_address', '')
        ->call('saveEducation')
        ->assertHasNoErrors()
        ->assertSet('step', 3);

    // Overlong school address errors on school_address itself.
    $component
        ->set('step', 2)
        ->set('school_address', str_repeat('a', 256))
        ->call('saveEducation')
        ->assertHasErrors('school_address');
    expect($component->instance()->getErrorBag()->first('school_address'))->toContain('Alamat sekolah');

    // Empty guardian fields are valid.
    $component
        ->set('step', 3)
        ->set('father_name', 'Bapak Contoh')
        ->set('father_education', 'SMA')
        ->set('father_occupation', 'Petani')
        ->set('mother_name', 'Ibu Contoh')
        ->set('mother_education', 'SMA')
        ->set('mother_occupation', 'Ibu Rumah Tangga')
        ->set('guardian_phone', '')
        ->call('saveFamily')
        ->assertHasNoErrors()
        ->assertSet('step', 4);

    // Overlong guardian phone errors on guardian_phone itself.
    $component
        ->set('step', 3)
        ->set('guardian_phone', str_repeat('1', 21))
        ->call('saveFamily')
        ->assertHasErrors('guardian_phone');
    expect($component->instance()->getErrorBag()->first('guardian_phone'))->toContain('Telepon wali');
});

// 5. The exam empty state distinguishes not-yet-eligible from eligible-but-unscheduled.
test('exam empty state distinguishes eligibility by application status', function () {
    // Draft: not yet at the exam stage.
    $draftUser = makeCamaba();
    app(ApplicationService::class)->draftFor($draftUser);
    $this->actingAs($draftUser);
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Belum masuk tahap ujian')
        ->assertSee('Status pendaftaran Anda saat ini: Draf')
        ->assertDontSee('Jadwal ujian belum tersedia');

    // Submitted but not verified: still not the exam stage.
    $submittedUser = makeCamaba();
    $submitted = pk2Submitted($submittedUser, 1);
    $this->actingAs($submittedUser);
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Belum masuk tahap ujian')
        ->assertSee('Status pendaftaran Anda saat ini: Diajukan');

    // Verified: eligible, schedule simply not published/assigned yet.
    $submitted->forceFill(['status' => ApplicationStatus::Verified])->save();
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Jadwal ujian belum tersedia')
        ->assertSee('sudah terverifikasi panitia')
        ->assertDontSee('Belum masuk tahap ujian');
});

// 6. An available published schedule is still displayed normally.
test('published exam schedule is still displayed', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, User::count() + 1);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill([
        'status' => 'pending',
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
    ])->save();
    app(PaymentService::class)->verify($application->payment->fresh(), $admin);
    $application = $application->fresh();

    app(SelectionFlowService::class)->updateSetting($application->admissionPeriod, null, [
        'selection_flow' => SelectionFlow::WrittenOnly->value,
        'written_pass_enabled' => false,
        'written_pass_score' => null,
        'written_weight' => null,
        'interview_weight' => null,
    ], $admin);

    $scheduleService = app(ExamScheduleService::class);
    $schedule = $scheduleService->create([
        'admission_period_id' => AdmissionPeriod::current()->id,
        'admission_wave_id' => null,
        'admission_path_id' => null,
        'exam_type' => ExamType::Written->value,
        'title' => 'Ujian Tulis Paket 2',
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu ujian.',
    ], $admin);
    $session = $scheduleService->createSession($schedule, [
        'name' => 'Sesi 1',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung A',
        'room' => 'A-101',
        'capacity' => 10,
        'sort_order' => 1,
    ], $admin);
    app(ExamPlacementService::class)->assign($session, $application, $admin);
    $scheduleService->publish($schedule, $admin);

    $this->actingAs($camaba);
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Ujian Tulis Paket 2')
        ->assertSee('Unduh Kartu Ujian');
});

// 7 + 10. Document-caused revision shows document guidance; resubmit rules unchanged.
test('document rejection revision shows document guidance and resubmits through existing flow', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pk2Submitted($camaba);

    $document = $application->documents()->firstOrFail();
    app(DocumentService::class)->reject($document, $admin, 'Perlu diperbaiki.');

    $application = $application->fresh();
    expect($application->status)->toBe(ApplicationStatus::NeedsRevision);

    $this->actingAs($camaba);
    $this->get(route('camaba.dokumen'))
        ->assertOk()
        ->assertSee('Perbaiki dokumen yang ditolak')
        ->assertSee($document->requirement->name)
        ->assertDontSee('Perbaiki pembayaran');

    // Existing resubmit mechanism still works after replacing the file.
    $requirement = $document->requirement;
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
    expect($resubmitted->status)->toBe(ApplicationStatus::Submitted);
});

// 8. A payment rejection is never mislabelled as a document rejection.
test('payment rejection revision is not mislabelled as document rejection', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);

    app(PaymentService::class)->reject($application->payment, $admin, 'Bukti buram, unggah ulang.');

    $application = $application->fresh();
    expect($application->status)->toBe(ApplicationStatus::NeedsRevision)
        ->and($application->payment->status->value)->toBe('rejected');

    $this->actingAs($camaba);
    $this->get(route('camaba.dokumen'))
        ->assertOk()
        ->assertSee('Perbaiki pembayaran')
        ->assertSee('Bukti buram, unggah ulang.')
        ->assertSee(route('camaba.pembayaran'))
        ->assertDontSee('Perbaiki dokumen yang ditolak');
});

// 9. Simultaneous problems are all shown with their own guidance.
test('simultaneous revision problems are all shown with appropriate links', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'pending',
    ])->save();

    app(PaymentService::class)->reject($application->fresh()->payment, $admin, 'Nominal tidak sesuai.');
    $application = $application->fresh();
    app(DocumentService::class)->reject($application->documents()->firstOrFail(), $admin, 'Perlu dipindai ulang.');
    $application->snapshotProfile()->update(['nik' => null]);

    $application = $application->fresh();
    expect($application->status)->toBe(ApplicationStatus::NeedsRevision);

    $this->actingAs($camaba);
    $this->get(route('camaba.dokumen'))
        ->assertOk()
        ->assertSee('Perbaiki dokumen yang ditolak')
        ->assertSee('Perbaiki pembayaran')
        ->assertSee('Perbaiki data formulir')
        ->assertSee(route('camaba.pembayaran'))
        ->assertSee(route('camaba.formulir'));
});
