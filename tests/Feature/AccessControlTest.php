<?php

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\Permission as PermissionEnum;
use App\Enums\UserType;
use App\Livewire\Admin\Assignments\Index as AssignmentsIndex;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Auth\Login;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\Permission as PermissionModel;
use App\Models\Role as RoleModel;
use App\Models\StaffAssignment;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Support\AccessCatalog;
use Database\Seeders\AccessSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

test('access catalogue seeds every implemented permission and role template idempotently', function () {
    $this->seed(AccessSeeder::class);
    $this->seed(AccessSeeder::class);

    expect(PermissionModel::count())->toBe(count(AccessCatalog::permissionNames()))
        ->and(PermissionModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(AccessCatalog::permissionNames())->sort()->values()->all());

    $all = count(AccessCatalog::permissionNames());

    foreach (AccessCatalog::roles() as $name => $template) {
        $role = RoleModel::query()->where('name', $name)->first();

        expect($role)->not->toBeNull("Role {$name} tidak dibuat.");

        $expected = $template['permissions'] === '*' ? $all : count($template['permissions']);

        expect($role->permissions()->count())->toBe($expected, "Jumlah izin role {$name} tidak sesuai.");
    }

    $superAdmin = RoleModel::query()->where('name', 'super_admin')->firstOrFail();

    expect($superAdmin->is_system)->toBeTrue()
        ->and($superAdmin->permissions()->count())->toBe($all);

    $externalRoleNames = AccessCatalog::externalRoles();

    foreach ($externalRoleNames as $externalRole) {
        expect(AccessCatalog::roles())->toHaveKey($externalRole);
    }
});

test('multiple roles combine until an active role narrows effective permissions', function () {
    $this->seed(AccessSeeder::class);

    $staff = makeUser('akademik');

    expect($staff->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'penguji_ujian_tulis', 'verifikator_berkas']);

    // No explicit active role: the union of every assigned role applies.
    expect($staff->hasPermission(PermissionEnum::DocumentsVerify))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::SelectionManage))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::ExamSchedulesManage))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::MasterManage))->toBeFalse();

    expect($staff->setActiveRole('verifikator_berkas'))->toBeTrue();
    expect($staff->hasPermission(PermissionEnum::DocumentsVerify))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::SelectionManage))->toBeFalse()
        ->and($staff->hasPermission(PermissionEnum::ExamSchedulesManage))->toBeFalse();

    expect($staff->setActiveRole('penguji_ujian_tulis'))->toBeTrue();
    expect($staff->hasPermission(PermissionEnum::ExamSchedulesManage))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::DocumentsVerify))->toBeFalse();

    expect($staff->setActiveRole(null))->toBeTrue();
    expect($staff->hasPermission(PermissionEnum::DocumentsVerify))->toBeTrue()
        ->and($staff->hasPermission(PermissionEnum::SelectionManage))->toBeTrue();
});

test('a user cannot switch to an unassigned role and super admin stays authoritative', function () {
    $this->seed(AccessSeeder::class);

    $staff = makeUser('akademik');

    expect($staff->setActiveRole('super_admin'))->toBeFalse()
        ->and(session('active_role'))->toBeNull();

    expect($staff->setActiveRole('verifikator_berkas'))->toBeTrue()
        ->and(session('active_role'))->toBe('verifikator_berkas');

    // Attempting an unassigned role leaves the previous valid selection intact.
    expect($staff->setActiveRole('super_admin'))->toBeFalse()
        ->and(session('active_role'))->toBe('verifikator_berkas');

    $admin = makeUser('admin');
    $admin->assignRole('verifikator_berkas');
    $admin->setActiveRole('verifikator_berkas');

    // The super admin template cannot be narrowed by the active-role switch.
    expect($admin->hasPermission(PermissionEnum::RolesManage))->toBeTrue()
        ->and($admin->hasPermission(PermissionEnum::UsersAssignRoles))->toBeTrue();
});

test('deactivated roles stop granting permissions and cannot remain the active role', function () {
    $this->seed(AccessSeeder::class);

    $role = RoleModel::create([
        'name' => 'operator_audit',
        'guard_name' => 'web',
        'label' => 'Operator Audit',
        'is_active' => true,
    ]);
    $role->syncPermissions([PermissionEnum::PermissionsManage->value]);

    $staff = makeUser('akademik');
    $staff->assignRole('operator_audit');

    expect($staff->setActiveRole('operator_audit'))->toBeTrue()
        ->and($staff->fresh()->hasPermission(PermissionEnum::PermissionsManage))->toBeTrue();

    $role->forceFill(['is_active' => false])->save();

    expect($staff->fresh()->activeRoleName())->toBeNull()
        ->and($staff->fresh()->hasPermission(PermissionEnum::PermissionsManage))->toBeFalse()
        ->and($staff->fresh()->hasPermission(PermissionEnum::DocumentsVerify))->toBeTrue();
});

test('inactive or expired accounts have no effective permissions', function () {
    $this->seed(AccessSeeder::class);

    $user = makeUser('admin');

    $user->forceFill(['is_active' => false])->save();
    expect($user->fresh()->hasPermission(PermissionEnum::ApplicationsViewAny))->toBeFalse();

    $user->forceFill(['is_active' => true, 'access_expires_at' => now()->subDay()])->save();
    expect($user->fresh()->hasPermission(PermissionEnum::ApplicationsViewAny))->toBeFalse();

    $user->forceFill(['access_expires_at' => now()->addDay()])->save();
    expect($user->fresh()->hasPermission(PermissionEnum::ApplicationsViewAny))->toBeTrue();
});

test('external accounts receive exactly the permissions granted by their roles', function () {
    $this->seed(AccessSeeder::class);

    $external = makeUser('external');
    $external->forceFill(['user_type' => UserType::External])->save();
    $external = $external->fresh();

    // The seeded auditor role is read-only.
    expect($external->hasPermission(PermissionEnum::ApplicationsView))->toBeTrue()
        ->and($external->hasPermission(PermissionEnum::DocumentsView))->toBeTrue()
        ->and($external->hasPermission(PermissionEnum::DocumentsDownload))->toBeTrue()
        ->and($external->hasPermission(PermissionEnum::DocumentsVerify))->toBeFalse()
        ->and($external->hasPermission(PermissionEnum::SelectionManage))->toBeFalse();

    // Roles are the single source of authority: granting a permission to the
    // assigned role takes effect without a second account-type override.
    RoleModel::findByName('auditor')
        ->givePermissionTo(PermissionEnum::SelectionManage->value);

    expect($external->fresh()->hasPermission(PermissionEnum::SelectionManage))->toBeTrue();
});

test('data scope limits tables and direct access until an assignment grants access', function () {
    seedPmb();
    $this->seed(AccessSeeder::class);

    [$programA, $programB] = StudyProgram::query()->limit(2)->get()->all();

    $appA = app(ApplicationService::class)->draftFor(makeCamaba());
    $appB = app(ApplicationService::class)->draftFor(makeCamaba());

    $appA->forceFill(['study_program_choice_1_id' => $programA->id])->save();
    $appB->forceFill(['study_program_choice_1_id' => $programB->id])->save();

    $staff = makeUser('akademik');
    $staff->dataScopes()->where('scope_type', UserDataScope::TYPE_ALL)->delete();
    $staff->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
        'scope_id' => $programA->id,
    ]);

    $visible = Application::query()->visibleTo($staff->fresh())->pluck('id')->all();

    expect($visible)->toContain($appA->id)
        ->and($visible)->not->toContain($appB->id)
        ->and($staff->fresh()->canAccessApplication($appA))->toBeTrue()
        ->and($staff->fresh()->canAccessApplication($appB))->toBeFalse();

    // A direct URL to an out-of-scope application is rejected.
    $this->actingAs($staff->fresh())
        ->get(route('admin.applications.show', $appB))
        ->assertForbidden();

    // An assignment opens exactly that application while it is still open.
    $assignment = StaffAssignment::create([
        'user_id' => $staff->id,
        'application_id' => $appB->id,
        'task_type' => AssignmentTaskType::DocumentVerification,
        'status' => AssignmentStatus::Assigned,
    ]);

    expect($staff->fresh()->canAccessApplication($appB))->toBeTrue()
        ->and(Application::query()->visibleTo($staff->fresh())->pluck('id')->all())->toContain($appB->id);

    $assignment->forceFill(['status' => AssignmentStatus::Completed])->save();

    expect($staff->fresh()->canAccessApplication($appB))->toBeFalse();
});

test('assignment tasks gate document and payment verification policies', function () {
    seedPmb();
    $this->seed(AccessSeeder::class);

    $appA = app(ApplicationService::class)->draftFor(makeCamaba());
    $appB = app(ApplicationService::class)->draftFor(makeCamaba());

    $requirement = makeDocumentRequirement();

    $documentA = ApplicationDocument::create([
        'application_id' => $appA->id,
        'document_requirement_id' => $requirement->id,
        'file_path' => 'pmb/documents/'.$appA->id.'/uji.pdf',
        'original_name' => 'uji.pdf',
        'mime_type' => 'application/pdf',
        'size_kb' => 10,
        'status' => 'pending',
        'uploaded_at' => now(),
    ]);

    $staff = makeUser('akademik');
    $staff->dataScopes()->where('scope_type', UserDataScope::TYPE_ALL)->delete();

    StaffAssignment::create([
        'user_id' => $staff->id,
        'application_id' => $appA->id,
        'task_type' => AssignmentTaskType::DocumentVerification,
        'status' => AssignmentStatus::Assigned,
    ]);

    expect($staff->fresh()->canPerformTask($appA, AssignmentTaskType::DocumentVerification))->toBeTrue()
        ->and($staff->fresh()->canPerformTask($appA, AssignmentTaskType::PaymentVerification))->toBeFalse()
        ->and($staff->fresh()->canPerformTask($appB, AssignmentTaskType::DocumentVerification))->toBeFalse();

    expect(Gate::forUser($staff->fresh())->allows('verify', $documentA))->toBeTrue();

    $documentB = ApplicationDocument::create([
        'application_id' => $appB->id,
        'document_requirement_id' => $requirement->id,
        'file_path' => 'pmb/documents/'.$appB->id.'/uji.pdf',
        'original_name' => 'uji.pdf',
        'mime_type' => 'application/pdf',
        'size_kb' => 10,
        'status' => 'pending',
        'uploaded_at' => now(),
    ]);

    expect(Gate::forUser($staff->fresh())->allows('verify', $documentB))->toBeFalse();

    StaffAssignment::create([
        'user_id' => $staff->id,
        'application_id' => $appB->id,
        'task_type' => AssignmentTaskType::PaymentVerification,
        'status' => AssignmentStatus::Assigned,
    ]);

    expect($staff->fresh()->canPerformTask($appB, AssignmentTaskType::PaymentVerification))->toBeTrue();
});

test('scoped staff cannot download out-of-scope private files', function () {
    seedPmb();
    $this->seed(AccessSeeder::class);
    Storage::fake('local');

    [$programA, $programB] = StudyProgram::query()->limit(2)->get()->all();

    $appA = app(ApplicationService::class)->draftFor(makeCamaba());
    $appB = app(ApplicationService::class)->draftFor(makeCamaba());
    $appA->forceFill(['study_program_choice_1_id' => $programA->id])->save();
    $appB->forceFill(['study_program_choice_1_id' => $programB->id])->save();

    $requirement = makeDocumentRequirement();

    $documentB = ApplicationDocument::create([
        'application_id' => $appB->id,
        'document_requirement_id' => $requirement->id,
        'file_path' => 'pmb/documents/'.$appB->id.'/rahasia.pdf',
        'original_name' => 'rahasia.pdf',
        'mime_type' => 'application/pdf',
        'size_kb' => 10,
        'status' => 'pending',
        'uploaded_at' => now(),
    ]);

    Storage::disk('local')->put($documentB->file_path, 'rahasia');

    $paymentB = makePaymentFor($appB, [
        'proof_path' => 'pmb/payments/'.$appB->id.'/bukti.pdf',
        'status' => 'pending',
        'paid_at' => now()->toDateString(),
    ]);
    Storage::disk('local')->put($paymentB->proof_path, 'bukti');

    $staff = makeUser('akademik');
    $staff->dataScopes()->where('scope_type', UserDataScope::TYPE_ALL)->delete();
    $staff->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
        'scope_id' => $programA->id,
    ]);

    $this->actingAs($staff->fresh())
        ->get(route('files.document', $documentB))
        ->assertForbidden();

    $this->actingAs($staff->fresh())
        ->get(route('files.payment', $paymentB))
        ->assertForbidden();
});

test('external accounts can read and download but never verify through policies', function () {
    seedPmb();
    $this->seed(AccessSeeder::class);

    $application = app(ApplicationService::class)->draftFor(makeCamaba());
    $application->forceFill(['status' => ApplicationStatus::Submitted, 'submitted_at' => now()])->save();
    $requirement = makeDocumentRequirement();

    $document = ApplicationDocument::create([
        'application_id' => $application->id,
        'document_requirement_id' => $requirement->id,
        'file_path' => 'pmb/documents/'.$application->id.'/uji.pdf',
        'original_name' => 'uji.pdf',
        'mime_type' => 'application/pdf',
        'size_kb' => 10,
        'status' => 'pending',
        'uploaded_at' => now(),
    ]);

    $external = makeUser('external');

    StaffAssignment::create([
        'user_id' => $external->id,
        'application_id' => $application->id,
        'task_type' => AssignmentTaskType::DocumentVerification,
        'status' => AssignmentStatus::Assigned,
    ]);

    expect(Gate::forUser($external)->allows('view', $application))->toBeTrue()
        ->and(Gate::forUser($external)->allows('download', $document))->toBeTrue()
        ->and(Gate::forUser($external)->allows('verify', $document))->toBeFalse();
});

test('switching active roles is validated and written to the audit trail', function () {
    $this->seed(AccessSeeder::class);

    $staff = makeUser('akademik');

    $this->actingAs($staff)
        ->post(route('admin.switch-role'), ['role' => 'verifikator_berkas'])
        ->assertRedirect();

    expect(session('active_role'))->toBe('verifikator_berkas');

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $staff->id,
        'action' => 'auth.role_switched',
    ]);

    $this->actingAs($staff)
        ->post(route('admin.switch-role'), ['role' => 'super_admin'])
        ->assertSessionHasErrors('role');

    expect(session('active_role'))->toBe('verifikator_berkas');
});

test('login, logout, and failed login attempts are audited', function () {
    $this->seed(AccessSeeder::class);

    $user = makeUser('admin', ['email' => 'audit@example.com']);

    Livewire::test(Login::class)
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($user->fresh());

    expect($user->fresh()->last_login_at)->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'action' => 'auth.login',
    ]);

    $this->post(route('logout'))->assertRedirect(route('home'));

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'action' => 'auth.logout',
    ]);

    $failed = makeUser('camaba', ['email' => 'failed@example.com']);

    Livewire::test(Login::class)
        ->set('form.email', $failed->email)
        ->set('form.password', 'password-salah')
        ->call('login')
        ->assertHasErrors('form.credentials');

    $log = ActivityLog::query()->where('action', 'auth.login_failed')->latest('id')->firstOrFail();

    expect($log->metadata['email'])->toBe('failed@example.com');
});

test('expired accounts are logged out and audited on the next request', function () {
    $this->seed(AccessSeeder::class);

    $user = makeUser('admin');
    $user->forceFill(['access_expires_at' => now()->subMinute()])->save();

    $this->actingAs($user->fresh())
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'action' => 'auth.access_revoked',
    ]);
});

test('super admin can create a role with granular permissions but cannot change super admin', function () {
    $this->seed(AccessSeeder::class);

    $admin = makeUser('admin');
    $this->actingAs($admin);

    Livewire::test(RolesIndex::class)
        ->call('create')
        ->set('form.name', 'operator_verifikasi')
        ->set('form.label', 'Operator Verifikasi')
        ->set('form.description', 'Membantu verifikasi berkas.')
        ->set('form.is_active', true)
        ->set('form.permissions', [
            PermissionEnum::ApplicationsView->value,
            PermissionEnum::DocumentsView->value,
        ])
        ->call('save')
        ->assertHasNoErrors();

    $role = RoleModel::findByName('operator_verifikasi');

    expect($role)->not->toBeNull()
        ->and($role->permissions->pluck('name')->sort()->values()->all())
        ->toBe([PermissionEnum::ApplicationsView->value, PermissionEnum::DocumentsView->value]);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'access.role_created',
        'subject_id' => $role->id,
    ]);

    $superAdmin = RoleModel::findByName('super_admin');

    Livewire::test(RolesIndex::class)
        ->call('edit', $superAdmin->id)
        ->set('form.label', 'Diubah')
        ->call('save')
        ->assertHasErrors('action');
});

test('user access management assigns multiple roles and data scopes', function () {
    $this->seed(AccessSeeder::class);

    $admin = makeUser('admin');
    $target = makeUser('keuangan');

    $this->actingAs($admin);

    Livewire::test(UsersIndex::class)
        ->call('edit', $target->id)
        ->set('form.user_type', UserType::Internal->value)
        ->set('form.roles', ['verifikator_berkas', 'panitia_seleksi'])
        ->set('form.scopes', ['period:1'])
        ->call('save')
        ->assertHasNoErrors();

    $target = $target->fresh();

    expect($target->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'verifikator_berkas'])
        ->and($target->dataScopes()->count())->toBe(1)
        ->and($target->dataScopes()->first()->scope_type)->toBe(UserDataScope::TYPE_PERIOD);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'access.user_updated',
        'subject_id' => $target->id,
    ]);
});

test('only a super admin can grant or modify the super admin role', function () {
    $this->seed(AccessSeeder::class);

    $systemAdmin = makeUser('admin');
    $systemAdmin->syncRoles(['admin_sistem']);

    $superAdmin = makeUser('admin', ['email' => 'root@example.test']);
    $target = makeUser('keuangan');

    $this->actingAs($systemAdmin->fresh());

    Livewire::test(UsersIndex::class)
        ->call('edit', $target->id)
        ->set('form.roles', ['super_admin'])
        ->call('save')
        ->assertHasErrors('form.roles');

    expect($target->fresh()->hasRole('super_admin'))->toBeFalse();

    Livewire::test(UsersIndex::class)
        ->call('edit', $superAdmin->id)
        ->set('form.roles', ['verifikator_berkas'])
        ->call('save')
        ->assertHasErrors('form.roles');

    expect($superAdmin->fresh()->hasRole('super_admin'))->toBeTrue();
});

test('assignment management creates, updates, and audits staff assignments', function () {
    seedPmb();
    $this->seed(AccessSeeder::class);

    $admin = makeUser('admin');
    $staff = makeUser('akademik');
    $application = app(ApplicationService::class)->draftFor(makeCamaba());

    $this->actingAs($admin);

    Livewire::test(AssignmentsIndex::class)
        ->call('create')
        ->set('form.user_id', $staff->id)
        ->set('form.application_id', $application->id)
        ->set('form.task_type', AssignmentTaskType::DocumentVerification->value)
        ->set('form.due_at', '')
        ->set('form.notes', 'Tugas uji')
        ->call('save')
        ->assertHasNoErrors();

    $assignment = StaffAssignment::query()->firstOrFail();

    expect($assignment->user_id)->toBe($staff->id)
        ->and($assignment->application_id)->toBe($application->id)
        ->and($assignment->status)->toBe(AssignmentStatus::Assigned);

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'assignment.created',
        'subject_id' => $assignment->id,
    ]);

    Livewire::test(AssignmentsIndex::class)
        ->call('updateStatus', $assignment->id, AssignmentStatus::Completed->value)
        ->assertHasNoErrors();

    expect($assignment->fresh()->status)->toBe(AssignmentStatus::Completed)
        ->and($assignment->fresh()->completed_at)->not->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'assignment.status_changed',
        'subject_id' => $assignment->id,
    ]);
});
