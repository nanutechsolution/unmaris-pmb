<?php

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\SelectionStatus;
use App\Livewire\Camaba\Documents;
use App\Livewire\Camaba\Wizard;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\SelectionResult;
use App\Models\StudyProgram;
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
 * P1 regression coverage: global stage orientation (stepper, grouped
 * sidebar, dashboard checklist + single primary nextAction) derived from
 * one source — Application::registrationStages()/actionChecklist().
 */

function p1WilayahChain(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
}

function p1Choose(Application $application): void
{
    $path = AdmissionPath::active()->firstOrFail();
    $program = StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $wave = AdmissionWave::query()
        ->where('admission_period_id', $application->admission_period_id)
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->first();

    app(ApplicationService::class)->saveChoices($application->fresh(), [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave?->id,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => null,
    ]);
}

function p1SetPaymentStatus(Application $application, PaymentStatus $status): void
{
    $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
    $payment->forceFill([
        'status' => $status,
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'verified_at' => $status === PaymentStatus::Verified ? now() : null,
    ])->save();
}

function p1CompleteDraft($camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return $application->fresh();
}

function p1Submitted($camaba, int $offset = 0): Application
{
    return app(ApplicationService::class)->submit(p1CompleteDraft($camaba, $offset));
}

/** @return array<string, array<string, mixed>> */
function p1Stages(Application $application): array
{
    return collect($application->fresh()->registrationStages())->keyBy('key')->all();
}

/** @return array<string, array<string, mixed>> */
function p1Checklist(Application $application): array
{
    return collect($application->fresh()->actionChecklist())->keyBy('key')->all();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

// 1. New account is directed to Mulai Pendaftaran and creates nothing.
test('new account is directed to mulai pendaftaran without creating an application', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Mulai Pendaftaran')
        ->assertSee(route('camaba.mulai'));

    expect(Application::where('user_id', $camaba->id)->count())->toBe(0);
});

// 2. Draft without choices stays directed to Mulai Pendaftaran.
test('draft without choices is directed to mulai pendaftaran', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    expect($application->nextAction())->toBe([
        'label' => 'Mulai pendaftaran: pilih jalur dan program studi',
        'route' => 'camaba.mulai',
    ]);

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Mulai pendaftaran: pilih jalur dan program studi');
});

// 3 + 16. A pending payment verification never blocks form filling.
test('pending payment does not block filling the form', function () {
    p1WilayahChain();
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p1Choose($application);
    p1SetPaymentStatus($application, PaymentStatus::Pending);

    $this->actingAs($camaba);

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
        ->assertSet('step', 2);

    expect($camaba->fresh()->profile?->nik)->toBe('1234567890123456')
        ->and($application->fresh()->payment?->status)->toBe(PaymentStatus::Pending);
});

// 4. A pending payment verification never blocks document upload.
test('pending payment does not block document upload', function () {
    Storage::fake('local');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p1Choose($application);
    p1SetPaymentStatus($application, PaymentStatus::Pending);
    $requirement = $application->fresh()->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    $this->actingAs($camaba);

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'))
        ->assertHasNoErrors();

    expect($application->fresh()->documents()->where('document_requirement_id', $requirement->id)->exists())->toBeTrue()
        ->and($application->fresh()->payment?->status)->toBe(PaymentStatus::Pending);
});

// 5. An uploaded but unverified proof is not presented as a completed payment.
test('unverified payment proof is not shown as completed payment', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p1Choose($application);
    p1SetPaymentStatus($application, PaymentStatus::Pending);

    $stages = p1Stages($application);

    expect($stages['pembayaran']['state'])->toBe('waiting')
        ->and($stages['pembayaran']['hint'])->toContain('Menunggu verifikasi')
        ->and(p1Checklist($application)['pembayaran']['state'])->toBe('waiting');

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Pembayaran menunggu verifikasi panitia')
        ->assertDontSee('Pembayaran pendaftaran terverifikasi');
});

// 6. An incomplete form directs the applicant to the form.
test('incomplete form directs to the form', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p1Choose($application);
    p1SetPaymentStatus($application, PaymentStatus::Verified);

    expect($application->fresh()->nextAction()['route'])->toBe('camaba.formulir');
});

// 7. A rejected document in a revision directs to the documents page.
test('rejected document directs to the documents page', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);

    $document = $application->documents()->firstOrFail();
    app(DocumentService::class)->reject($document, $admin, 'Perlu diperbaiki.');

    $application = $application->fresh();

    expect($application->status)->toBe(ApplicationStatus::NeedsRevision)
        ->and($application->nextAction()['route'])->toBe('camaba.dokumen');
});

// 8. With every requirement met, submission works through the existing mechanism.
test('complete application is directed to submission and submits through the existing flow', function () {
    $camaba = makeCamaba();
    $application = p1CompleteDraft($camaba);

    expect($application->nextAction()['route'])->toBe('camaba.dokumen')
        ->and(p1Checklist($application)['pengajuan']['route'] ?? null)->toBe('camaba.dokumen');

    $this->actingAs($camaba);

    Livewire::test(Documents::class)
        ->call('submit')
        ->assertRedirect(route('camaba.dashboard'));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Submitted);
});

// 9. needs_revision points at the section that actually needs fixing.
test('needs revision is directed to the section that needs fixing', function () {
    // Document rejection -> documents page (form data is complete).
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);
    app(DocumentService::class)->reject($application->documents()->firstOrFail(), $admin, 'Perlu diperbaiki.');

    expect($application->fresh()->nextAction()['route'])->toBe('camaba.dokumen');

    // Incomplete form data in the snapshot -> form page.
    $other = makeCamaba();
    $otherApplication = p1Submitted($other, 1);
    $otherApplication->snapshotProfile()->update(['nik' => null]);
    $otherApplication->forceFill(['status' => ApplicationStatus::NeedsRevision])->save();

    expect($otherApplication->fresh()->nextAction()['route'])->toBe('camaba.formulir');
});

// 10. Submitted / under-review applications point at committee review information.
test('submitted and under review applications point at committee review information', function () {
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);

    expect($application->nextAction())->toBe([
        'label' => 'Menunggu proses verifikasi panitia',
        'route' => 'camaba.dashboard',
    ]);

    $application->forceFill(['status' => ApplicationStatus::UnderReview])->save();

    expect($application->fresh()->nextAction())->toBe([
        'label' => 'Menunggu proses verifikasi panitia',
        'route' => 'camaba.dashboard',
    ]);

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Menunggu proses verifikasi panitia');
});

// 11. A verified application is directed to the exam stage as appropriate.
test('verified application is directed to the exam stage', function () {
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);
    $application->forceFill(['status' => ApplicationStatus::Verified])->save();

    $application = $application->fresh();
    $stages = p1Stages($application);

    expect($application->nextAction()['route'])->toBe('camaba.exam-schedule')
        ->and($stages['pemeriksaan']['state'])->toBe('done')
        ->and($stages['ujian']['state'])->toBe('current');
});

// 12. An unannounced result is never presented as a failure.
test('unannounced result is not presented as failure', function () {
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);
    $this->actingAs($camaba);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Hasil belum diumumkan')
        ->assertDontSee('Selamat, Anda Lulus')
        ->assertDontSee('Belum Lulus Seleksi')
        ->assertDontSee('Tidak Lulus');

    SelectionResult::create([
        'application_id' => $application->id,
        'status' => SelectionStatus::Pending,
        'announced_at' => null,
    ]);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Keputusan seleksi sedang diproses')
        ->assertDontSee('Belum Lulus Seleksi');
});

// 13. An announced result shows the official decision.
test('announced result shows the official decision', function () {
    $camaba = makeCamaba();
    $application = p1Submitted($camaba);
    $application->forceFill(['status' => ApplicationStatus::Accepted])->save();
    $this->actingAs($camaba);

    SelectionResult::updateOrCreate(
        ['application_id' => $application->id],
        ['status' => SelectionStatus::Passed, 'announced_at' => now()],
    );

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Selamat, Anda Lulus!');

    expect(p1Stages($application)['ujian']['state'])->toBe('done');

    SelectionResult::query()->where('application_id', $application->id)->update([
        'status' => SelectionStatus::Failed->value,
    ]);
    $application->forceFill(['status' => ApplicationStatus::Rejected])->save();

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Belum Lulus Seleksi');
});

// 14. Stepper stages and checklist stay consistent with the actual status.
test('stepper stages and checklist are consistent with the actual application status', function () {
    // Empty draft: mulai is current, payment/exam/review are future stages,
    // form and documents stay available for parallel work.
    $camaba = makeCamaba();
    $empty = app(ApplicationService::class)->draftFor($camaba);
    $stages = p1Stages($empty);

    expect($stages['mulai']['state'])->toBe('current')
        ->and($stages['pembayaran']['state'])->toBe('locked')
        ->and($stages['formulir']['state'])->not->toBe('locked')
        ->and($stages['dokumen']['state'])->not->toBe('locked')
        ->and($stages['pemeriksaan']['state'])->toBe('locked')
        ->and($stages['ujian']['state'])->toBe('locked')
        ->and(p1Checklist($empty)['pilihan'])->toMatchArray(['state' => 'action', 'route' => 'camaba.mulai']);

    // Choices made, payment pending, form empty: payment waits, form is current.
    $pending = app(ApplicationService::class)->draftFor(makeCamaba());
    p1Choose($pending);
    p1SetPaymentStatus($pending, PaymentStatus::Pending);
    $stages = p1Stages($pending);

    expect($stages['mulai']['state'])->toBe('done')
        ->and($stages['pembayaran']['state'])->toBe('waiting')
        ->and($stages['formulir']['state'])->toBe('current')
        ->and(p1Checklist($pending)['pembayaran']['state'])->toBe('waiting')
        ->and(p1Checklist($pending)['profile']['route'])->toBe('camaba.formulir');

    // Complete draft: first three stages done, document/submission current.
    $complete = p1CompleteDraft(makeCamaba(), 2);
    $stages = p1Stages($complete);

    expect($stages['mulai']['state'])->toBe('done')
        ->and($stages['pembayaran']['state'])->toBe('done')
        ->and($stages['formulir']['state'])->toBe('done')
        ->and($stages['dokumen']['state'])->toBe('current')
        ->and(p1Checklist($complete)['pengajuan']['state'])->toBe('action');

    // Submitted: document stage done, committee review current.
    $submitted = app(ApplicationService::class)->submit(p1CompleteDraft(makeCamaba(), 3));
    $stages = p1Stages($submitted);

    expect($stages['dokumen']['state'])->toBe('done')
        ->and($stages['pemeriksaan']['state'])->toBe('current')
        ->and($stages['ujian']['state'])->toBe('locked')
        ->and(p1Checklist($submitted)['pemeriksaan']['state'])->toBe('waiting');

    // Revision: document stage needs work again and is current.
    Storage::fake('local');
    $admin = makeUser('admin');
    $revision = p1Submitted(makeCamaba(), 4);
    app(DocumentService::class)->reject($revision->documents()->firstOrFail(), $admin, 'Perlu diperbaiki.');
    $stages = p1Stages($revision);

    expect($stages['dokumen']['state'])->toBe('current')
        ->and($stages['dokumen']['hint'])->toContain('Perlu perbaikan')
        ->and($stages['pemeriksaan']['hint'])->toContain('Dikembalikan');
});

// 15. Mobile navigation and the compact stage summary remain usable.
test('mobile navigation and compact stage summary are rendered', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Buka menu navigasi')
        ->assertSee('Setelah Pengajuan')
        ->assertSee('Tutup menu navigasi')
        ->assertSee('Tahap 1 dari 6')
        ->assertSee(route('camaba.formulir'))
        ->assertSee(route('camaba.dokumen'));
});

// 16. Later-stage menus stay visible with honest status without locking
//     parallel work that is already allowed.
test('later stage menus explain their status without locking parallel work', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p1Choose($application);
    p1SetPaymentStatus($application, PaymentStatus::Pending);

    $stages = p1Stages($application);

    expect($stages['formulir']['state'])->not->toBe('locked')
        ->and($stages['dokumen']['state'])->not->toBe('locked')
        ->and($stages['ujian']['state'])->toBe('locked');

    $this->actingAs($camaba);

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee(route('camaba.exam-schedule'))
        ->assertSee(route('camaba.hasil'))
        ->assertSee('Belum diumumkan')
        ->assertSee('Setelah pendaftaran terverifikasi');

    $this->get(route('camaba.formulir'))->assertOk();
    $this->get(route('camaba.dokumen'))->assertOk();
    $this->get(route('camaba.hasil'))->assertOk();
});
