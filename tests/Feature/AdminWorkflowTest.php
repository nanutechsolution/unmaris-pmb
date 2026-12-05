<?php

use App\Enums\ApplicationStatus;
use App\Enums\SelectionStatus;
use App\Livewire\Admin\Documents\VerificationQueue as DocumentQueue;
use App\Livewire\Admin\Master\ProgramManager;
use App\Livewire\Admin\Payments\VerificationQueue as PaymentQueue;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use App\Services\SettingService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('administrator can open every admin page', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    $this->actingAs($admin);

    $routes = [
        'admin.dashboard',
        'admin.applications.index',
        'admin.payments.index',
        'admin.documents.index',
        'admin.selection.index',
        'admin.master.programs',
        'admin.master.periods',
        'admin.committees.index',
        'admin.master.paths',
        'admin.master.requirements',
        'admin.master.payment-methods',
        'admin.settings',
        'admin.users',
        'admin.roles',
        'admin.permissions',
        'admin.assignments',
        'admin.logs',
    ];

    foreach ($routes as $name) {
        $this->get(route($name))->assertOk();
    }

    $this->get(route('admin.applications.show', $application))->assertOk();
});

test('academic staff can verify and select while finance staff cannot open selection', function () {
    $this->actingAs(makeUser('akademik'));

    foreach ([
        'admin.dashboard',
        'admin.applications.index',
        'admin.documents.index',
        'admin.selection.index',
        'admin.logs',
    ] as $name) {
        $response = $this->get(route($name));
        expect($response->status(), $name)->toBe(200);
    }

    $this->actingAs(makeUser('keuangan'));

    foreach ([
        'admin.dashboard',
        'admin.applications.index',
        'admin.payments.index',
    ] as $name) {
        $this->get(route($name))->assertOk();
    }

    $this->get(route('admin.selection.index'))->assertForbidden();
    $this->get(route('admin.documents.index'))->assertForbidden();
    $this->get(route('admin.master.programs'))->assertForbidden();
});

test('admin can verify payment and document to make an application ready for selection', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = $service->submit($application);

    $application->payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'pending',
    ])->save();

    app(PaymentService::class)->verify($application->payment, $admin);

    expect($application->fresh()->status)->toBe(ApplicationStatus::UnderReview);

    foreach ($application->requiredDocumentRequirements() as $requirement) {
        $document = $application->documents()
            ->where('document_requirement_id', $requirement->id)
            ->firstOrFail();

        app(DocumentService::class)->approve($document, $admin);
    }

    expect($application->fresh()->status)->toBe(ApplicationStatus::Verified)
        ->and($application->fresh()->payment->status->value)->toBe('verified');

    app(SelectionService::class)->decide(
        $application->fresh(),
        SelectionStatus::Passed,
        82.5,
        90,
        'Selamat bergabung.',
        $admin,
        $application->study_program_choice_1_id,
    );

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->selection->status)->toBe(SelectionStatus::Passed)
        ->and($application->selection->announced_at)->toBeNull()
        ->and($application->accepted_study_program_id)->toBe($application->study_program_choice_1_id);
});

test('selection result is only announced to the applicant after admin announcement', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $application = makeSubmittedApplication($camaba, $admin);
    app(PaymentService::class)->verify($application->payment, $admin);

    $application->refresh();
    expect($application->status)->toBe(ApplicationStatus::Verified);

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        85,
        95,
        'Diterima pada pilihan pertama.',
        $admin,
    );

    $this->actingAs($camaba);
    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Hasil belum diumumkan')
        ->assertDontSee('Selamat, Anda Lulus!');

    app(SelectionService::class)->announce($application->fresh(), $admin);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Selamat, Anda Lulus!')
        ->assertSee($application->firstChoice->name);
});

test('rejecting a required document moves the application to needs revision', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $service = app(ApplicationService::class);
    $application = $service->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);
    $application = $service->submit($application);

    $document = $application->documents()->firstOrFail();

    app(DocumentService::class)->reject($document, $admin, 'Hasil pindai tidak terbaca.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision)
        ->and($document->fresh()->status->value)->toBe('rejected');
});

test('admin verification queue renders pending documents and payment records', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $application = makeSubmittedApplication($camaba, $admin);
    $document = $application->documents()->firstOrFail();
    $document->forceFill(['status' => 'pending'])->save();
    $document->activeVersion?->forceFill([
        'status' => 'pending',
        'verified_at' => null,
        'verified_by' => null,
    ])->save();

    $this->actingAs($admin);

    Livewire::test(DocumentQueue::class)
        ->assertOk()
        ->assertSee($document->requirement->name)
        ->call('openReview', $document->id, 'approved')
        ->assertSet('reviewingId', $document->id)
        ->call('confirmReview')
        ->assertHasNoErrors();

    expect($document->fresh()->status->value)->toBe('approved');
});

test('admin cannot access applicant-only result data of another user through policies', function () {
    $admin = makeUser('admin');
    $owner = makeCamaba();
    $other = makeCamaba();

    $this->actingAs($owner);
    $application = app(ApplicationService::class)->draftFor($owner);

    $this->actingAs($other);
    $this->get(route('admin.applications.show', $application))->assertForbidden();

    $this->actingAs($admin);
    $this->get(route('admin.applications.show', $application))->assertOk();
});

test('payment verification queue verifies a pending proof from the admin panel', function () {
    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);

    $this->actingAs($admin);

    Livewire::test(PaymentQueue::class)
        ->call('openReview', $application->payment->id, 'verified')
        ->assertSet('reviewingId', $application->payment->id)
        ->call('confirmReview')
        ->assertHasNoErrors();

    expect($application->payment->fresh()->status->value)->toBe('verified')
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Verified);
});

test('selection decision and announcement are managed from the admin panel', function () {
    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);

    app(PaymentService::class)->verify($application->payment, $admin);
    $application->refresh();
    expect($application->status)->toBe(ApplicationStatus::Verified);

    $this->actingAs($admin);

    Livewire::test(SelectionIndex::class)
        ->call('openDecision', $application->id)
        ->set('decision', SelectionStatus::Passed->value)
        ->set('written_score', '80')
        ->set('interview_score', '90')
        ->set('notes', 'Diterima pada pilihan pertama.')
        ->set('accepted_program_id', $application->study_program_choice_1_id)
        ->call('saveDecision')
        ->assertHasNoErrors();

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->selection->status)->toBe(SelectionStatus::Passed)
        ->and($application->selection->final_score)->toBe('85.00')
        ->and($application->selection->announced_at)->toBeNull();

    Livewire::test(SelectionIndex::class)
        ->call('announce', $application->id)
        ->assertHasNoErrors();

    expect($application->selection->fresh()->announced_at)->not->toBeNull();
});

test('administrator can create and deactivate a study program from master data', function () {
    $this->actingAs(makeUser('admin'));

    Livewire::test(ProgramManager::class)
        ->call('create')
        ->set('form.code', 'pendidikan-bahasa-inggris')
        ->set('form.name', 'Pendidikan Bahasa Inggris')
        ->set('form.degree', 'S1')
        ->set('form.faculty', 'FKIP')
        ->set('form.quota', '40')
        ->set('form.is_active', true)
        ->call('save')
        ->assertHasNoErrors();

    $program = StudyProgram::where('code', 'pendidikan-bahasa-inggris')->firstOrFail();

    expect($program->name)->toBe('Pendidikan Bahasa Inggris')
        ->and($program->quota)->toBe(40)
        ->and($program->is_active)->toBeTrue();

    Livewire::test(ProgramManager::class)
        ->call('toggle', $program->id)
        ->assertHasNoErrors();

    expect($program->fresh()->is_active)->toBeFalse();
});

test('administrator can save site settings and publish an announcement', function () {
    $this->actingAs(makeUser('admin'));

    Livewire::test(SettingsIndex::class)
        ->set('settings.campus_name', 'Universitas Stella Maris Sumba')
        ->set('settings.campus_short_name', 'UNMARIS')
        ->set('settings.campus_address', 'Jl. Karya Kasih No. 5, Tambolaka')
        ->set('settings.campus_email', 'pmb@unmaris.ac.id')
        ->set('settings.campus_whatsapp', '6281216156883')
        ->set('settings.pmb_tagline', 'Pendaftaran Mahasiswa Baru')
        ->set('settings.registration_fee_note', 'Biaya pendaftaran sesuai jalur.')
        ->set('settings.payment_instructions', 'Bayar melalui rekening resmi kampus.')
        ->call('saveSettings')
        ->assertHasNoErrors();

    expect(app(SettingService::class)->get('campus_name'))->toBe('Universitas Stella Maris Sumba');

    Livewire::test(SettingsIndex::class)
        ->call('createAnnouncement')
        ->set('announcement.title', 'Pengumuman Tes Seleksi')
        ->set('announcement.body', 'Tes seleksi dilaksanakan sesuai jadwal resmi.')
        ->set('announcement.is_published', true)
        ->call('saveAnnouncement')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Pengumuman Tes Seleksi');
});

test('admin navigation only exposes actions allowed for each role', function () {
    $this->actingAs(makeUser('keuangan'))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('admin/seleksi', false)
        ->assertDontSee('admin/verifikasi-dokumen', false)
        ->assertDontSee('admin/log-aktivitas', false);

    $this->actingAs(makeUser('akademik'))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('admin/verifikasi-dokumen', false)
        ->assertSee('admin/seleksi', false)
        ->assertSee('admin/log-aktivitas', false)
        ->assertDontSee('admin/verifikasi-pembayaran', false);

    $this->actingAs(makeUser('admin'))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('admin/verifikasi-pembayaran', false)
        ->assertSee('admin/verifikasi-dokumen', false)
        ->assertSee('admin/seleksi', false);
});
