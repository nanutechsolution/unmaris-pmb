<?php

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\DocumentStatus;
use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Livewire\Admin\Documents\VerificationQueue as DocumentQueue;
use App\Livewire\Admin\Payments\VerificationQueue as PaymentQueue;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ExamParticipant;
use App\Models\SelectionResult;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/*
 * Paket A regression coverage: role landing/workspaces (penguji &
 * pewawancara), view-vs-verify consistency across route/mount/menu/actions,
 * dashboard log scoping, policy-gated action visibility with modal-local
 * authorization errors, and unchanged service-level guards.
 */

function pkAUser(string $role, bool $scoped = false): User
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

function pkAScopeToProgram(User $user, int $programId): User
{
    $user->dataScopes()->where('scope_type', UserDataScope::TYPE_ALL)->delete();
    $user->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
        'scope_id' => $programId,
    ]);

    return $user->fresh();
}

function pkAAssign(User $user, Application $application, AssignmentTaskType $task): StaffAssignment
{
    return StaffAssignment::create([
        'user_id' => $user->id,
        'application_id' => $application->id,
        'task_type' => $task,
        'status' => AssignmentStatus::Assigned,
    ]);
}

function pkASubmitted(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return app(ApplicationService::class)->submit($application);
}

function pkAVerified(User $camaba, User $admin, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill(['status' => 'pending'])->save();
    app(PaymentService::class)->verify($application->payment->fresh(), $admin);

    return $application->fresh();
}

function pkAPendingPayment(Application $application): \App\Models\Payment
{
    $application->payment->forceFill([
        'status' => PaymentStatus::Pending,
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
    ])->save();

    return $application->fresh()->payment;
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

// 1. Penguji Ujian Tulis lands on a workspace they can open.
test('exam proctor lands on attendance workspace instead of the forbidden dashboard', function () {
    $penguji = pkAUser('penguji_ujian_tulis');

    $this->actingAs($penguji)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.exam.attendance'));

    // The general dashboard itself stays gated for this role.
    $this->actingAs($penguji)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

// 2 + 3. Pewawancara has a working selection workspace but no manage/announce rights.
test('interviewer opens the selection workspace but cannot manage or announce decisions', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkAVerified($camaba, $admin);
    $pewawancara = pkAUser('pewawancara');

    $this->actingAs($pewawancara)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.selection.index'));

    $this->actingAs($pewawancara)
        ->get(route('admin.selection.index'))
        ->assertOk()
        ->assertSee('Seleksi & Kelulusan');

    expect(Gate::forUser($pewawancara)->allows('manageSelection', $application))->toBeFalse()
        ->and(fn () => app(SelectionService::class)->decide(
            $application,
            SelectionStatus::Passed,
            80,
            80,
            null,
            $pewawancara,
            $application->study_program_choice_1_id,
        ))->toThrow(RuntimeException::class);

    // The decision modal never opens for the interviewer.
    Livewire::test(SelectionIndex::class)
        ->call('openDecision', $application->id)
        ->assertSet('editingId', null);
});

// 4. Penguji assessment is scoped by assignment and mirrors the written score.
test('exam proctor records written scores only within assignment scope', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkAVerified($camaba, $admin);

    // Attended written participant (score mirror target).
    $scheduleService = app(ExamScheduleService::class);
    $schedule = $scheduleService->create([
        'admission_period_id' => AdmissionPeriod::current()->id,
        'admission_wave_id' => null,
        'admission_path_id' => null,
        'exam_type' => ExamType::Written->value,
        'title' => 'Ujian Tulis Paket A',
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu.',
    ], $admin);
    $session = $scheduleService->createSession($schedule, [
        'name' => 'Sesi A', 'start_time' => '08:00', 'end_time' => '10:00',
        'location' => 'Kampus', 'building' => 'Gedung A', 'room' => 'A-1',
        'capacity' => 10, 'sort_order' => 1,
    ], $admin);
    $participant = ExamParticipant::create([
        'exam_session_id' => $session->id,
        'application_id' => $application->id,
        'exam_type' => ExamType::Written->value,
        'status' => ExamParticipantStatus::Attended->value,
        'assigned_by' => $admin->id,
        'assigned_at' => now(),
        'checked_in_at' => now(),
        'checked_in_by' => $admin->id,
    ]);

    // Scoped proctor without assignment: applicant invisible, no assess access.
    $penguji = pkAUser('penguji_ujian_tulis', scoped: true);
    $this->actingAs($penguji);
    $this->get(route('admin.selection.index'))
        ->assertOk()
        ->assertDontSee($camaba->name);

    Livewire::test(SelectionIndex::class)
        ->call('openAssess', $application->id)
        ->assertHasErrors('assess');

    // With a WrittenExam assignment the score can be recorded.
    pkAAssign($penguji, $application, AssignmentTaskType::WrittenExam);
    expect($penguji->fresh()->canPerformTask($application, AssignmentTaskType::WrittenExam))->toBeTrue();

    Livewire::test(SelectionIndex::class)
        ->call('openAssess', $application->id)
        ->assertSet('assessCanWritten', true)
        ->assertSet('assessCanInterview', false)
        ->set('assess_written', '77')
        ->call('saveAssess')
        ->assertHasNoErrors();

    $selection = SelectionResult::query()->where('application_id', $application->id)->firstOrFail();

    // SSOT: the score lives only on selection_results; the legacy
    // participant column is never written by selection scoring anymore.
    expect((float) $selection->written_score)->toBe(77.0)
        ->and($selection->status)->toBe(SelectionStatus::Pending)
        ->and($participant->fresh()->score)->toBeNull();
});

// 5 + 11. payments.view monitors but cannot verify (service also refuses).
test('payments view only user can monitor the queue but cannot verify', function () {
    $camaba = makeCamaba();
    $application = pkASubmitted($camaba);
    $payment = pkAPendingPayment($application);
    $rektor = pkAUser('rektor');

    $this->actingAs($rektor);
    $this->get(route('admin.payments.index'))
        ->assertOk()
        ->assertSee($payment->invoice_number);

    Livewire::test(PaymentQueue::class)
        ->assertDontSee('openReview('.$payment->id)
        ->call('openReview', $payment->id, 'verified')
        ->assertHasErrors('review');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and(fn () => app(PaymentService::class)->verify($payment->fresh(), $rektor))
        ->toThrow(RuntimeException::class);
});

// 6. payments.verify still requires the task assignment.
test('payment verification requires task assignment beyond the verify permission', function () {
    $camaba = makeCamaba();
    $application = pkASubmitted($camaba);
    $payment = pkAPendingPayment($application);

    $keuangan = pkAUser('verifikator_keuangan', scoped: true);
    pkAScopeToProgram($keuangan, (int) $application->study_program_choice_1_id);
    $keuangan = $keuangan->fresh();

    expect($keuangan->hasPermission(Permission::PaymentsVerify))->toBeTrue()
        ->and($keuangan->can('verify', $payment))->toBeFalse()
        ->and(fn () => app(PaymentService::class)->verify($payment->fresh(), $keuangan))
        ->toThrow(RuntimeException::class);

    $this->actingAs($keuangan);
    Livewire::test(PaymentQueue::class)
        ->assertDontSee('openReview('.$payment->id);

    pkAAssign($keuangan, $application, AssignmentTaskType::PaymentVerification);

    expect($keuangan->fresh()->can('verify', $payment))->toBeTrue();

    Livewire::test(PaymentQueue::class)
        ->assertSee('openReview('.$payment->id)
        ->call('openReview', $payment->id, 'verified')
        ->assertHasNoErrors()
        ->call('confirmReview')
        ->assertHasNoErrors();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Verified);
});

// 7. The same view/verify+task behaviour applies to documents.
test('document queue separates view access from verify permission and task', function () {
    $camaba = makeCamaba();
    $application = pkASubmitted($camaba);
    $document = $application->documents()->firstOrFail();

    // View-only monitoring role.
    $rektor = pkAUser('rektor');
    $this->actingAs($rektor);
    $this->get(route('admin.documents.index'))->assertOk();
    Livewire::test(DocumentQueue::class)
        ->assertDontSee('openReview('.$document->id);

    // Verify permission without task: no buttons, service refuses.
    $berkas = pkAUser('verifikator_berkas', scoped: true);
    pkAScopeToProgram($berkas, (int) $application->study_program_choice_1_id);
    $berkas = $berkas->fresh();

    expect($berkas->can('verify', $document))->toBeFalse()
        ->and(fn () => app(DocumentService::class)->approve($document->fresh(), $berkas))
        ->toThrow(RuntimeException::class);

    $this->actingAs($berkas);
    Livewire::test(DocumentQueue::class)
        ->assertDontSee('openReview('.$document->id);

    // With the DocumentVerification assignment the action becomes available.
    pkAAssign($berkas, $application, AssignmentTaskType::DocumentVerification);

    Livewire::test(DocumentQueue::class)
        ->assertSee('openReview('.$document->id)
        ->call('openReview', $document->id, 'approved')
        ->assertHasNoErrors()
        ->call('confirmReview')
        ->assertHasNoErrors();

    expect($document->fresh()->status)->toBe(DocumentStatus::Approved);
});

// 8. Sidebar destinations never 403 for the roles that see them.
test('sidebar never links roles into forbidden destinations', function () {
    $penguji = pkAUser('penguji_ujian_tulis');
    $this->actingAs($penguji);
    $this->get(route('admin.exam.attendance'))
        ->assertOk()
        ->assertDontSee('href="'.route('admin.dashboard').'"', false)
        ->assertSee('href="'.route('admin.exam.participants').'"', false);

    $pewawancara = pkAUser('pewawancara');
    $this->actingAs($pewawancara);
    $this->get(route('admin.selection.index'))
        ->assertOk()
        ->assertDontSee('href="'.route('admin.dashboard').'"', false);
});

// 9. Dashboard recent logs respect the same data scope as the Logs page.
test('dashboard recent logs respect the users data scope', function () {
    $admin = makeUser('admin');
    $programA = \App\Models\StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $programB = \App\Models\StudyProgram::active()->whereKeyNot($programA->id)->orderBy('sort_order')->firstOrFail();

    $appA = app(ApplicationService::class)->draftFor(makeCamaba());
    $appA->forceFill(['study_program_choice_1_id' => $programA->id])->save();
    $appB = app(ApplicationService::class)->draftFor(makeCamaba());
    $appB->forceFill(['study_program_choice_1_id' => $programB->id])->save();

    ActivityLog::create([
        'user_id' => $admin->id, 'application_id' => $appA->id,
        'action' => 'application.submitted', 'description' => 'LOGDALAMXYZ',
        'created_at' => now()->subMinute(),
    ]);
    ActivityLog::create([
        'user_id' => $admin->id, 'application_id' => $appB->id,
        'action' => 'application.submitted', 'description' => 'LOGLOBARLUARXYZ',
        'created_at' => now(),
    ]);

    $ketua = pkAUser('ketua_prodi', scoped: true);
    pkAScopeToProgram($ketua, $programA->id);

    $this->actingAs($ketua->fresh());
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('LOGDALAMXYZ')
        ->assertDontSee('LOGLOBARLUARXYZ');
});

// 12. Authorization failure inside the modal is shown in the modal and input survives.
test('modal authorization failure is visible in the modal and keeps typed input', function () {
    $camaba = makeCamaba();
    $application = pkASubmitted($camaba);
    $payment = pkAPendingPayment($application);

    $keuangan = pkAUser('verifikator_keuangan', scoped: true);
    pkAScopeToProgram($keuangan, (int) $application->study_program_choice_1_id);
    $assignment = pkAAssign($keuangan, $application, AssignmentTaskType::PaymentVerification);
    $this->actingAs($keuangan->fresh());

    $component = Livewire::test(PaymentQueue::class)
        ->call('openReview', $payment->id, 'verified')
        ->assertHasNoErrors()
        ->set('notes', 'catatan modal uji');

    // Assignment revoked between open and confirm.
    $assignment->delete();

    $component
        ->call('confirmReview')
        ->assertHasErrors('review')
        ->assertSet('notes', 'catatan modal uji')
        ->assertSet('reviewingId', $payment->id)
        ->assertSee('tidak memiliki penugasan', false);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

// 13 + 15. Previously working roles and super admin are unchanged.
test('dashboard capable roles still land on the dashboard and super admin keeps full access', function () {
    $adminPmb = pkAUser('admin_pmb');
    $this->actingAs($adminPmb)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
    $this->actingAs($adminPmb)->get(route('admin.selection.index'))->assertOk();
    $this->actingAs($adminPmb)->get(route('admin.payments.index'))->assertOk();

    $superAdmin = makeUser('admin');
    $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($superAdmin)->get(route('admin.selection.index'))->assertOk();
    $this->actingAs($superAdmin)->get(route('admin.payments.index'))->assertOk();
    $this->actingAs($superAdmin)->get(route('admin.documents.index'))->assertOk();
});

// 14. The session active role is respected.
test('session active role narrows permissions', function () {
    $user = User::factory()->create();
    $user->forceFill(['user_type' => UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles(['verifikator_keuangan', 'penguji_ujian_tulis']);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );
    $user = $user->fresh();

    expect($user->hasPermission(Permission::PaymentsVerify))->toBeTrue();

    $this->actingAs($user)->withSession(['active_role' => 'penguji_ujian_tulis']);

    expect($user->fresh()->hasPermission(Permission::PaymentsVerify))->toBeFalse();

    $this->actingAs($user->fresh())
        ->withSession(['active_role' => 'penguji_ujian_tulis'])
        ->get(route('admin.payments.index'))
        ->assertForbidden();
});
