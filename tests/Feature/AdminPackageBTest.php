<?php

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\ReferralCommissionStatus;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Livewire\Admin\Assignments\Index as AssignmentsIndex;
use App\Livewire\Admin\Committees\Index as CommitteesIndex;
use App\Livewire\Admin\Master\PeriodManager;
use App\Livewire\Admin\Master\ProgramManager;
use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\ReferralCommission;
use App\Models\Role as RoleModel;
use App\Models\StaffAssignment;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionService;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * Paket B regression coverage: sensitive admin actions require an explicit
 * confirmation modal (object identity, consequence, specific confirm
 * label, loading/double-click protection, errors inside the modal).
 * Executors and their backend authorization remain unchanged.
 */

function pkBUser(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );

    return $user->fresh();
}

function pkBSubmitted(User $camaba): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    return app(ApplicationService::class)->submit($application);
}

function pkBVerified(User $camaba, User $admin): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill(['status' => 'pending'])->save();
    app(PaymentService::class)->verify($application->payment->fresh(), $admin);

    return $application->fresh();
}

function pkBCommission(Application $application, User $actor, float $amount = 100000): ReferralCommission
{
    $category = \App\Models\ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->firstOrFail();
    app(ApplicationService::class)->recordReferrer($application->fresh(), [
        'referrer_name' => 'Sinta Mahasiswa',
        'referral_category_id' => $category->id,
    ], $actor);

    // Recording a referrer on a paid application may already generate the
    // commission; reuse it instead of violating the unique constraint.
    $existing = ReferralCommission::query()->where('application_id', $application->id)->first();
    if ($existing) {
        return $existing;
    }

    return ReferralCommission::create([
        'application_id' => $application->id,
        'referrer_name' => 'Sinta Mahasiswa',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => $amount,
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

// ADM-02: commission approval requires confirmation and shows identity/amount.
test('commission approval executes only after confirmation and cannot double-fire', function () {
    $keuangan = pkBUser('verifikator_keuangan');
    $application = pkBSubmitted(makeCamaba());
    $commission = pkBCommission($application, $keuangan);
    $this->actingAs($keuangan);

    $component = Livewire::test(ReferralsIndex::class)
        ->call('openConfirmCommission', $commission->id, 'approve')
        ->assertSee('Sinta Mahasiswa')
        ->assertSee('100.000');

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::PendingApproval);

    $component->call('closeConfirm');
    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::PendingApproval);

    $component
        ->call('openConfirmCommission', $commission->id, 'approve')
        ->call('confirmCommission')
        ->assertHasNoErrors()
        ->assertSet('confirmingCommissionId', null);

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved);

    // Re-confirming after the modal closed is a no-op (double-click safe).
    $component->call('confirmCommission');
    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved);
});

// ADM-02: mark-ready-to-pay also requires confirmation.
test('mark ready to pay executes only after confirmation', function () {
    $keuangan = pkBUser('verifikator_keuangan');
    $application = pkBSubmitted(makeCamaba());
    $commission = pkBCommission($application, $keuangan);
    app(CommissionService::class)->approve($commission, $keuangan);
    $this->actingAs($keuangan);

    $component = Livewire::test(ReferralsIndex::class)
        ->call('openConfirmCommission', $commission->id, 'ready');

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved);

    $component->call('confirmCommission')->assertHasNoErrors();

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::ReadyToPay);
});

// ADM-02 unauthorized: route and gate still refuse.
test('referral approval routes refuse users without referrals manage', function () {
    $rektor = pkBUser('rektor');
    $this->actingAs($rektor)
        ->get(route('admin.referrals.index'))
        ->assertForbidden();
});

// ADM-03: announcement requires confirmation; context and counts are shown.
test('selection announcement executes only after explicit confirmation', function () {
    $adminPmb = pkBUser('admin_pmb');
    $camaba = makeCamaba();
    $application = pkBVerified($camaba, $adminPmb);

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Selamat bergabung.',
        $adminPmb,
        $application->study_program_choice_1_id,
    );

    $this->actingAs($adminPmb);
    $component = Livewire::test(SelectionIndex::class)
        ->call('openAnnounce', $application->id)
        ->assertSee('Publikasikan Hasil Seleksi')
        ->assertSee('Periode:');

    expect($application->fresh()->selection->announced_at)->toBeNull();

    $component->call('closeAnnounce');
    expect($application->fresh()->selection->announced_at)->toBeNull();

    $component
        ->call('openAnnounce', $application->id)
        ->call('confirmAnnounce')
        ->assertHasNoErrors()
        ->assertSet('announcingId', null);

    expect($application->fresh()->selection->announced_at)->not->toBeNull()
        ->and($camaba->fresh()->notifications()->get()->where('data.title', 'Pengumuman Hasil Seleksi')->count())->toBe(1);

    // A second confirm after the modal closed must not re-notify.
    $component->call('confirmAnnounce');
    expect($camaba->fresh()->notifications()->get()->where('data.title', 'Pengumuman Hasil Seleksi')->count())->toBe(1);
});

// ADM-03 unauthorized: interviewer cannot open the announcement confirmation.
test('interviewer cannot open the announcement confirmation', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkBVerified($camaba, $admin);
    app(SelectionService::class)->decide($application, SelectionStatus::Passed, 80, 90, null, $admin, $application->study_program_choice_1_id);

    $pewawancara = pkBUser('pewawancara');
    $this->actingAs($pewawancara);

    Livewire::test(SelectionIndex::class)
        ->call('openAnnounce', $application->id)
        ->assertHasErrors('announce')
        ->assertSet('announcingId', null);

    expect($application->fresh()->selection->announced_at)->toBeNull();
});

// ADM-09: Verify Now opens a readiness modal; confirm is blocked until prerequisites pass.
test('verify now requires confirmation with readiness summary and blocked prerequisites', function () {
    $adminPmb = pkBUser('admin_pmb');
    $camaba = makeCamaba();
    $application = pkBSubmitted($camaba);
    $this->actingAs($adminPmb);

    $component = Livewire::test(\App\Livewire\Admin\Applications\Show::class, ['application' => $application])
        ->call('openVerification')
        ->assertSet('showingVerification', true)
        ->assertSee('Prasyarat di atas belum terpenuhi');

    $component->call('confirmVerification');
    // Prerequisites are enforced: the application is not verified (the
    // existing workflow sync may move it to under_review) and the modal
    // stays open with its context intact.
    expect($application->fresh()->status)->not->toBe(ApplicationStatus::Verified)
        ->and($component->instance()->showingVerification)->toBeTrue();

    foreach ($application->fresh()->documents as $document) {
        app(DocumentService::class)->approve($document, $adminPmb);
    }

    $component
        ->call('openVerification')
        ->assertHasNoErrors()
        ->call('confirmVerification')
        ->assertSet('showingVerification', false);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Verified);
});

// ADM-15: user activate/deactivate and password reset require confirmation.
test('user activation toggle and password reset require confirmation', function () {
    Notification::fake();
    $adminSistem = pkBUser('admin_sistem');
    $target = pkBUser('operator_pmb');
    $this->actingAs($adminSistem);

    $component = Livewire::test(UsersIndex::class)
        ->call('openConfirmToggle', $target->id)
        ->assertSee('Nonaktifkan Akun');

    expect($target->fresh()->is_active)->toBeTrue();

    $component->call('closeConfirm');
    expect($target->fresh()->is_active)->toBeTrue();

    $component
        ->call('openConfirmToggle', $target->id)
        ->call('confirmAction')
        ->assertHasNoErrors()
        ->assertSet('confirmingUserId', null);

    expect($target->fresh()->is_active)->toBeFalse();

    // Self-deactivation is refused inside the modal and keeps it open.
    $component
        ->call('openConfirmToggle', $adminSistem->id)
        ->call('confirmAction')
        ->assertHasErrors('action')
        ->assertSet('confirmingUserId', $adminSistem->id);

    expect($adminSistem->fresh()->is_active)->toBeTrue();

    // Password reset email only goes out after confirmation.
    $component->call('closeConfirm');
    Notification::assertNothingSentTo($target, ResetPassword::class);

    $component
        ->call('openConfirmReset', $target->id)
        ->assertSee('Kirim Email Reset Password')
        ->call('confirmAction')
        ->assertHasNoErrors();

    Notification::assertSentTo($target, ResetPassword::class);
});

// ADM-15: role activation toggle requires confirmation; system roles stay guarded.
test('role activation toggle requires confirmation and system roles stay guarded', function () {
    $adminSistem = pkBUser('admin_sistem');
    $role = RoleModel::create([
        'name' => 'role_paket_b',
        'label' => 'Role Paket B',
        'description' => 'Uji konfirmasi toggle',
        'guard_name' => 'web',
        'is_system' => false,
        'is_active' => true,
    ]);
    $this->actingAs($adminSistem);

    $component = Livewire::test(RolesIndex::class)
        ->call('openConfirmToggle', $role->id)
        ->assertSee('Nonaktifkan Role');

    expect($role->fresh()->is_active)->toBeTrue();

    $component->call('confirmToggle')->assertHasNoErrors();
    expect($role->fresh()->is_active)->toBeFalse();

    $systemRole = RoleModel::findByName('super_admin');
    $component
        ->call('openConfirmToggle', $systemRole->id)
        ->call('confirmToggle')
        ->assertHasErrors('action');

    expect($systemRole->fresh()->is_active)->toBeTrue();
});

// ADM-15: committee public contact requires confirmation.
test('committee public contact toggle requires confirmation', function () {
    $adminPmb = pkBUser('admin_pmb');
    $year = AcademicYear::active() ?? AcademicYear::create([
        'name' => '2026/2027', 'starts_on' => now()->subYear()->toDateString(),
        'ends_on' => now()->addYear()->toDateString(), 'is_active' => true,
    ]);
    $committee = Committee::create([
        'academic_year_id' => $year->id,
        'name' => 'Panitia Paket B',
        'is_active' => true,
    ]);
    $memberUser = pkBUser('operator_pmb');
    $member = CommitteeMember::create([
        'committee_id' => $committee->id,
        'user_id' => $memberUser->id,
        'position' => 'anggota',
        'status' => 'active',
        'joined_at' => now()->toDateString(),
    ]);
    $this->actingAs($adminPmb);

    $component = Livewire::test(CommitteesIndex::class)
        ->set('selectedId', $committee->id)
        ->call('openConfirmPublicContact', $member->id)
        ->assertSee('Tampilkan sebagai Kontak Publik');

    expect($member->fresh()->is_public_contact)->toBeFalse();

    $component->call('confirmAction')->assertHasNoErrors();

    expect($member->fresh()->is_public_contact)->toBeTrue();
});

// ADM-15: master data toggles require confirmation (period activation side-effect explained).
test('master period activation requires confirmation and deactivates the previous period', function () {
    $adminPmb = pkBUser('admin_pmb');
    $current = AdmissionPeriod::current() ?? AdmissionPeriod::query()->firstOrFail();
    $next = AdmissionPeriod::create([
        'academic_year_id' => $current->academic_year_id,
        'name' => 'Periode Paket B',
        'slug' => 'periode-paket-b',
        'registration_start' => now()->addMonth()->toDateString(),
        'registration_end' => now()->addMonths(2)->toDateString(),
        'is_active' => false,
    ]);
    $current->forceFill(['is_active' => true])->save();
    $this->actingAs($adminPmb);

    $component = Livewire::test(PeriodManager::class)
        ->call('openConfirmToggle', $next->id)
        ->assertSee('Aktifkan Periode')
        ->assertSee('menjadi satu-satunya periode aktif');

    expect($next->fresh()->is_active)->toBeFalse();

    $component->call('closeConfirm');
    expect($next->fresh()->is_active)->toBeFalse();

    $component
        ->call('openConfirmToggle', $next->id)
        ->call('confirmToggle')
        ->assertHasNoErrors();

    expect($next->fresh()->is_active)->toBeTrue()
        ->and($current->fresh()->is_active)->toBeFalse();

    // Program toggle follows the same confirmation pattern.
    $program = StudyProgram::active()->firstOrFail();
    Livewire::test(ProgramManager::class)
        ->call('openConfirmToggle', $program->id)
        ->call('closeConfirm');

    expect($program->fresh()->is_active)->toBeTrue();
});

// ADM-15: assignment status changes require confirmation with from→to context.
test('assignment status change requires confirmation and cancel leaves status untouched', function () {
    $adminPmb = pkBUser('admin_pmb');
    $application = pkBSubmitted(makeCamaba());
    $assignment = StaffAssignment::create([
        'user_id' => $adminPmb->id,
        'application_id' => $application->id,
        'task_type' => AssignmentTaskType::DocumentVerification,
        'status' => AssignmentStatus::Assigned,
    ]);
    $this->actingAs($adminPmb);

    $component = Livewire::test(AssignmentsIndex::class)
        ->set('statusDrafts.'.$assignment->id, AssignmentStatus::Completed->value)
        ->call('openStatusConfirm', $assignment->id)
        ->assertSee('Ubah Status Penugasan');

    expect($assignment->fresh()->status)->toBe(AssignmentStatus::Assigned);

    $component->call('closeConfirm');
    expect($assignment->fresh()->status)->toBe(AssignmentStatus::Assigned);

    $component
        ->set('statusDrafts.'.$assignment->id, AssignmentStatus::Completed->value)
        ->call('openStatusConfirm', $assignment->id)
        ->call('confirmStatusChange')
        ->assertHasNoErrors()
        ->assertSet('confirmingAssignmentId', null);

    expect($assignment->fresh()->status)->toBe(AssignmentStatus::Completed)
        ->and($assignment->fresh()->completed_at)->not->toBeNull();
});
