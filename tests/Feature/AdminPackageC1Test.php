<?php

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Livewire\Admin\Applications\Show as ApplicationShow;
use App\Livewire\Admin\Assignments\Index as AssignmentsIndex;
use App\Models\Application;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use Livewire\Livewire;

/*
 * Paket C-1 regression coverage: unified applicant verification workspace
 * (stage strip, tabs, inline document/payment decisions through the same
 * executors), queue-to-workspace deep links, oldest-first pending queues,
 * assignment visibility, and server-side assignment search.
 */

function pkCUser(string $role, bool $scoped = false): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);

    if (! $scoped) {
        $user->dataScopes()->updateOrCreate(
            ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
            ['granted_by' => $user->id],
        );
    }

    return $user->fresh();
}

function pkCScopeToProgram(User $user, int $programId): User
{
    $user->dataScopes()->where('scope_type', UserDataScope::TYPE_ALL)->delete();
    $user->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
        'scope_id' => $programId,
    ]);

    return $user->fresh();
}

function pkCAssign(User $user, Application $application, AssignmentTaskType $task, ?string $dueAt = null): StaffAssignment
{
    return StaffAssignment::create([
        'user_id' => $user->id,
        'application_id' => $application->id,
        'task_type' => $task,
        'status' => AssignmentStatus::Assigned,
        'due_at' => $dueAt,
    ]);
}

function pkCSubmitted(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return app(ApplicationService::class)->submit($application);
}

function pkCPendingPayment(Application $application, ?string $paidAt = null): \App\Models\Payment
{
    $application->payment->forceFill([
        'status' => PaymentStatus::Pending,
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => $paidAt ?? now()->toDateString(),
    ])->save();

    return $application->fresh()->payment;
}

/**
 * A realistic pre-submission draft: choices saved, form complete, all
 * required documents uploaded as draft files, invoice present (verified by
 * the shared helper, to be overridden per test). Never submitted.
 */
function pkCDraftComplete(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application, 'draft');

    return $application->fresh();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

// Queue rows deep-link into the matching workspace tab.
test('queue rows link into the matching workspace tab and tabs render selectively', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $payment = pkCPendingPayment($application);
    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);

    $this->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSee('tab=dokumen', false);

    $this->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee('tab=pembayaran', false)
        ->assertSee($payment->invoice_number);

    $this->get(route('admin.applications.show', $application).'?tab=dokumen')
        ->assertOk()
        ->assertSee('Dokumen Pendaftaran')
        ->assertDontSee('Koreksi Data Pribadi');

    $this->get(route('admin.applications.show', $application).'?tab=pembayaran')
        ->assertOk()
        ->assertSee($payment->invoice_number)
        ->assertDontSee('Koreksi Data Pribadi');

    $this->get(route('admin.applications.show', $application).'?tab=formulir')
        ->assertOk()
        ->assertSee('Koreksi Data Pribadi');
});

// Default tabs follow the approved deterministic rules.
test('default workspace tab follows the deterministic rules', function () {
    $admin = makeUser('admin');

    // Clean submitted application with pending documents -> dokumen.
    $clean = pkCSubmitted(makeCamaba());
    $this->actingAs($admin);
    Livewire::test(ApplicationShow::class, ['application' => $clean])
        ->assertSet('activeTab', 'dokumen');

    // Payment-rejected revision -> pembayaran.
    $payApp = pkCSubmitted(makeCamaba(), 1);
    $payApp = pkCPendingPayment($payApp)->application;
    app(PaymentService::class)->reject($payApp->fresh()->payment, $admin, 'Bukti buram.');
    $this->actingAs($admin);
    Livewire::test(ApplicationShow::class, ['application' => $payApp->fresh()])
        ->assertSet('activeTab', 'pembayaran');

    // Both rejected -> dokumen first (approved deterministic order).
    $both = pkCPendingPayment(pkCSubmitted(makeCamaba(), 2))->application;
    app(PaymentService::class)->reject($both->fresh()->payment, $admin, 'Nominal salah.');
    app(DocumentService::class)->reject($both->fresh()->documents()->firstOrFail(), $admin, 'Perlu dipindai ulang.');
    $this->actingAs($admin);
    Livewire::test(ApplicationShow::class, ['application' => $both->fresh()])
        ->assertSet('activeTab', 'dokumen');
});

// Scope: out-of-scope staff cannot open the workspace at all.
test('workspace rejects users outside their data scope', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);

    $otherProgram = \App\Models\StudyProgram::active()
        ->whereKeyNot($application->study_program_choice_1_id)
        ->firstOrFail();
    $scoped = pkCScopeToProgram(pkCUser('verifikator_berkas', scoped: true), $otherProgram->id);

    $this->actingAs($scoped->fresh())
        ->get(route('admin.applications.show', $application))
        ->assertForbidden();
});

// Read-only roles see no mutation buttons in the workspace.
test('read only roles see no mutation buttons in the workspace', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $document = $application->documents()->firstOrFail();

    $rektor = pkCUser('rektor');
    $this->actingAs($rektor);

    $this->get(route('admin.applications.show', $application).'?tab=dokumen')
        ->assertOk()
        ->assertDontSee('openDocumentReview('.$document->id, false)
        ->assertDontSee('Verifikasi Sekarang');

    $this->get(route('admin.applications.show', $application).'?tab=pembayaran')
        ->assertOk()
        ->assertDontSee('openPaymentReview', false);
});

// Document decisions from the workspace follow the existing rules.
test('document approve and reject from the workspace follow existing rules', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $documents = $application->documents()->orderBy('id')->get();

    $berkas = pkCUser('verifikator_berkas', scoped: true);
    pkCScopeToProgram($berkas, (int) $application->study_program_choice_1_id);
    pkCAssign($berkas->fresh(), $application, AssignmentTaskType::DocumentVerification);
    $this->actingAs($berkas->fresh());

    $first = $documents[0];
    $second = $documents[1];

    // Cancel path: nothing changes.
    Livewire::test(ApplicationShow::class, ['application' => $application])
        ->call('openDocumentReview', $first->id, 'approved')
        ->call('closeDocumentReview');

    expect($first->fresh()->status)->toBe(DocumentStatus::Pending);

    // Approve path.
    Livewire::test(ApplicationShow::class, ['application' => $application->fresh()])
        ->call('openDocumentReview', $first->id, 'approved')
        ->call('confirmDocumentReview')
        ->assertHasNoErrors();

    expect($first->fresh()->status)->toBe(DocumentStatus::Approved);

    // Reject requires a reason, kept visible inside the modal.
    $component = Livewire::test(ApplicationShow::class, ['application' => $application->fresh()])
        ->call('openDocumentReview', $second->id, 'rejected')
        ->call('confirmDocumentReview')
        ->assertHasErrors('reviewNotes')
        ->assertSet('reviewingDocumentId', $second->id);

    expect($second->fresh()->status)->toBe(DocumentStatus::Pending);

    $component
        ->set('reviewNotes', 'Bagian identitas tidak terbaca.')
        ->call('confirmDocumentReview')
        ->assertHasNoErrors();

    expect($second->fresh()->status)->toBe(DocumentStatus::Rejected)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);
});

// Payment verification from the workspace follows the existing rules.
test('payment verification from the workspace follows existing rules', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $payment = pkCPendingPayment($application);

    $keuangan = pkCUser('verifikator_keuangan', scoped: true);
    pkCScopeToProgram($keuangan, (int) $application->study_program_choice_1_id);
    pkCAssign($keuangan->fresh(), $application, AssignmentTaskType::PaymentVerification);
    $this->actingAs($keuangan->fresh());

    $component = Livewire::test(ApplicationShow::class, ['application' => $application->fresh()])
        ->call('openPaymentReview', 'verified')
        ->assertSet('showingPaymentReview', true);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    $component->call('closePaymentReview');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    $component
        ->call('openPaymentReview', 'verified')
        ->call('confirmPaymentReview')
        ->assertHasNoErrors()
        ->assertSet('showingPaymentReview', false);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Verified);
});

// Final verification prerequisites stay enforced end to end.
test('final verification stays blocked until workspace prerequisites are met', function () {
    $adminPmb = pkCUser('admin_pmb');
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $this->actingAs($adminPmb);

    $component = Livewire::test(ApplicationShow::class, ['application' => $application])
        ->call('openVerification')
        ->call('confirmVerification');

    expect($application->fresh()->status)->not->toBe(ApplicationStatus::Verified);

    foreach ($application->fresh()->documents as $document) {
        Livewire::test(ApplicationShow::class, ['application' => $application->fresh()])
            ->call('openDocumentReview', $document->id, 'approved')
            ->call('confirmDocumentReview')
            ->assertHasNoErrors();
    }

    Livewire::test(ApplicationShow::class, ['application' => $application->fresh()])
        ->call('openVerification')
        ->call('confirmVerification')
        ->assertSet('showingVerification', false);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Verified);
});

// Unified timeline shows human labels and the correction audit entry.
test('unified timeline shows human readable history including corrections', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);

    app(ApplicationService::class)->correctSnapshot(
        $application->fresh(),
        'profile',
        ['phone' => '089999999999'],
        $admin,
        'Alasan uji koreksi C1',
    );

    $this->actingAs($admin);
    $this->get(route('admin.applications.show', $application).'?tab=riwayat')
        ->assertOk()
        ->assertSee('Pendaftaran: Diajukan')
        ->assertSee('Koreksi data profile')
        ->assertSee('Alasan uji koreksi C1');
});

// Pending queues are oldest first.
test('pending document and payment queues are oldest first', function () {
    $admin = pkCUser('admin_pmb');

    $oldest = pkCSubmitted(makeCamaba(), 10);
    $middle = pkCSubmitted(makeCamaba(), 11);
    $newest = pkCSubmitted(makeCamaba(), 12);

    foreach ([$oldest, $middle, $newest] as $index => $app) {
        $app->documents()->each(fn ($doc) => $doc->forceFill([
            'uploaded_at' => now()->subDays(3 - $index),
        ])->save());
        pkCPendingPayment($app, now()->subDays(3 - $index)->toDateString());
    }

    $this->actingAs($admin);

    // Enam dokumen wajib per pendaftar memenuhi halaman pertama (12 baris)
    // dengan dua pendaftar tertua; pendaftar terbaru ada di halaman dua.
    $this->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSeeInOrder([
            $oldest->user->name,
            $middle->user->name,
        ]);

    $this->get(route('admin.documents.index', ['page' => 2]))
        ->assertOk()
        ->assertSee($newest->user->name);

    $this->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSeeInOrder([
            $oldest->fresh()->payment->invoice_number,
            $middle->fresh()->payment->invoice_number,
            $newest->fresh()->payment->invoice_number,
        ]);
});

// Assignment context is visible in queues and in the workspace assignment card.
test('assignment context with due date is visible in queues and workspace', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $payment = pkCPendingPayment($application);
    $officer = pkCUser('verifikator_berkas');
    pkCAssign($officer, $application, AssignmentTaskType::DocumentVerification, now()->addDays(2)->toDateString());

    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);

    $this->get(route('admin.documents.index'))
        ->assertOk()
        ->assertSee($officer->name)
        ->assertSee('Penanggung jawab:');

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Penugasan')
        ->assertSee($officer->name)
        ->assertSee('Tenggat');
});

// Assignment application search finds applications beyond the newest twenty.
test('assignment application search finds older applications', function () {
    $targetCamaba = makeCamaba(['name' => 'Pendaftar Paling Lama C1']);
    $target = app(ApplicationService::class)->draftFor($targetCamaba);

    for ($i = 0; $i < 25; $i++) {
        app(ApplicationService::class)->draftFor(makeCamaba());
    }

    $adminPmb = pkCUser('admin_pmb');
    $this->actingAs($adminPmb);

    Livewire::test(AssignmentsIndex::class)
        ->call('create')
        ->set('applicationSearch', 'Paling Lama')
        ->assertSee('Pendaftar Paling Lama C1')
        ->assertSet('applicationSearch', 'Paling Lama');

    expect($target->fresh()->exists)->toBeTrue();
});

// Stage strip and tabs render on the workspace (structural/mobile presence).
test('workspace renders stage strip and tab navigation', function () {
    $camaba = makeCamaba();
    $application = pkCSubmitted($camaba);
    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Tahapan Pendaftaran')
        ->assertSee('role="tablist"', false)
        ->assertSee('Menunggu');
});

// The strip follows the canonical seven-stage applicant flow in order.
test('stage strip follows the canonical seven-stage applicant flow', function () {
    $application = pkCSubmitted(makeCamaba());
    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSeeInOrder([
            'Mulai Pendaftaran',
            'Pembayaran',
            'Formulir',
            'Dokumen & Pengajuan',
            'Pemeriksaan Panitia',
            'Seleksi',
            'Hasil',
        ]);
});

// Draft era: payment waits on the officer before submission exists, uploaded
// documents are files only (never approvals), and committee examination is
// still locked because nothing has been submitted yet.
test('draft with pending payment waits on officer and keeps committee review locked', function () {
    $draft = pkCDraftComplete(makeCamaba());
    pkCPendingPayment($draft);

    expect($draft->fresh()->status)->toBe(ApplicationStatus::Draft);

    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);
    $required = $draft->requiredDocumentRequirements()->count();

    $this->get(route('admin.applications.show', $draft))
        ->assertOk()
        ->assertSee('Menunggu verifikasi petugas')
        ->assertSee('Setelah pendaftaran diajukan')
        ->assertSee($required.'/'.$required.' wajib terunggah · 0 disetujui');

    Livewire::test(ApplicationShow::class, ['application' => $draft->fresh()])
        ->assertSet('activeTab', 'pembayaran');
});

// Draft era: a rejected payment proof still belongs to the payment stage and
// lands the officer on the payment tab — unless an explicit ?tab= wins.
test('draft with rejected payment lands on payment tab unless explicit tab wins', function () {
    $draft = pkCDraftComplete(makeCamaba(), 3);
    $payment = pkCPendingPayment($draft);
    $actor = makeUser('admin');

    app(PaymentService::class)->reject($payment->fresh(), $actor, 'Bukti tidak terbaca.');

    expect($draft->fresh()->status)->toBe(ApplicationStatus::Draft)
        ->and($draft->fresh()->payment->status)->toBe(PaymentStatus::Rejected);

    $admin = pkCUser('admin_pmb');
    $this->actingAs($admin);

    $this->get(route('admin.applications.show', $draft))
        ->assertOk()
        ->assertSee('Bukti ditolak — menunggu unggah ulang')
        ->assertSee('Setelah pendaftaran diajukan');

    Livewire::test(ApplicationShow::class, ['application' => $draft->fresh()])
        ->assertSet('activeTab', 'pembayaran');

    $this->get(route('admin.applications.show', $draft).'?tab=formulir')
        ->assertOk()
        ->assertSee('Koreksi Data Pribadi')
        ->assertDontSee($payment->invoice_number);
});

// After submission, document examination and payment verification are
// separate tracks: the documents stage is done once submitted, while the
// committee gate waits until every required document is approved.
test('documents and payment are examined separately after submission', function () {
    $actor = makeUser('admin');
    $application = pkCSubmitted(makeCamaba(), 4);
    $documents = $application->documents()->orderBy('id')->get();

    $viewer = pkCUser('admin_pmb');
    $this->actingAs($viewer);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Sudah diajukan')
        ->assertSee('0/'.$documents->count().' disetujui')
        ->assertSee('Menunggu pemeriksaan panitia');

    app(DocumentService::class)->approve($documents[0], $actor);

    expect($application->fresh()->status)->toBe(ApplicationStatus::UnderReview);

    foreach ($documents->skip(1) as $document) {
        app(DocumentService::class)->approve($document, $actor);
    }

    expect($application->fresh()->status)->toBe(ApplicationStatus::Verified);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Terverifikasi panitia');
});

// A rejected document sends the application back through the revision loop.
test('needs revision stage is shown for rejected documents', function () {
    $actor = makeUser('admin');
    $application = pkCSubmitted(makeCamaba(), 5);
    $document = $application->documents()->orderBy('id')->firstOrFail();

    app(DocumentService::class)->reject($document, $actor, 'Perlu dipindai ulang.');

    expect($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);

    $viewer = pkCUser('admin_pmb');
    $this->actingAs($viewer);

    $this->get(route('admin.applications.show', $application).'?tab=dokumen')
        ->assertOk()
        ->assertSee('Dikembalikan untuk perbaikan — unggah pengganti lalu kirim ulang');
});

// Withdrawn is terminal: committee examination is locked, never presented as
// waiting for the applicant or an officer.
test('withdrawn application does not show waiting states on the committee stage', function () {
    $application = pkCSubmitted(makeCamaba(), 6);
    $application->forceFill(['status' => ApplicationStatus::Withdrawn])->save();

    $viewer = pkCUser('admin_pmb');
    $this->actingAs($viewer);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Pendaftaran dibatalkan')
        ->assertDontSee('Menunggu petugas')
        ->assertDontSee('Menunggu camaba');
});

// Decision and announcement are separate events: selection completes at the
// decision, but the result stage only completes once actually announced.
test('selection completes at decision while result waits for announcement', function () {
    $actor = makeUser('admin');
    $application = pkCSubmitted(makeCamaba(), 7);

    foreach ($application->fresh()->documents as $document) {
        app(DocumentService::class)->approve($document, $actor);
    }

    expect($application->fresh()->status)->toBe(ApplicationStatus::Verified);

    app(SelectionService::class)->decide(
        $application->fresh(),
        SelectionStatus::Passed,
        80,
        85,
        'Lolos uji C1.',
        $actor,
        (int) $application->study_program_choice_1_id,
    );

    expect($application->fresh()->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->fresh()->selection->announced_at)->toBeNull();

    $viewer = pkCUser('admin_pmb');
    $this->actingAs($viewer);

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Keputusan sudah ditetapkan')
        ->assertSee('Menunggu pengumuman petugas')
        ->assertDontSee('Hasil sudah diumumkan');

    app(SelectionService::class)->announce($application->fresh(), $actor);

    expect($application->fresh()->selection->announced_at)->not->toBeNull();

    $this->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('Hasil sudah diumumkan');
});
