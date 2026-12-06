<?php

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Models\ActivityLog;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\SelectionResult;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\ExamPlacementService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionFlowService;
use App\Services\SelectionService;

/*
 * Paket A1 regression coverage: selection_results is the single source of
 * truth for exam scores. exam_participants.score is legacy operational
 * storage that selection logic must neither read for eligibility nor
 * write when recording scores.
 */

function pkSUser(string $role, bool $scoped = false): User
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

function pkSVerified(User $camaba, User $admin, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill(['status' => 'pending'])->save();
    app(PaymentService::class)->verify($application->payment->fresh(), $admin);

    return $application->fresh();
}

function pkSThresholdFlow(User $admin, ?\App\Models\AdmissionPeriod $period = null): void
{
    app(SelectionFlowService::class)->updateSetting($period ?? AdmissionPeriod::current(), null, [
        'selection_flow' => SelectionFlow::WrittenThenInterview->value,
        'written_pass_enabled' => true,
        'written_pass_score' => 70,
        'written_weight' => null,
        'interview_weight' => null,
    ], $admin);
}

/** @return array{0: \App\Models\ExamSchedule, 1: \App\Models\ExamSession} */
function pkSScheduleWithSession(User $admin, ExamType $type, string $title): array
{
    $service = app(ExamScheduleService::class);
    $schedule = $service->create([
        'admission_period_id' => AdmissionPeriod::current()->id,
        'admission_wave_id' => null,
        'admission_path_id' => null,
        'exam_type' => $type->value,
        'title' => $title,
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu ujian.',
    ], $admin);
    $session = $service->createSession($schedule, [
        'name' => 'Sesi SSOT',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung A',
        'room' => 'A-101',
        'capacity' => 10,
        'sort_order' => 1,
    ], $admin);

    return [$schedule, $session];
}

function pkSSelection(Application $application): ?SelectionResult
{
    return SelectionResult::query()->where('application_id', $application->id)->first();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

// 1 + 2. Both score types are stored only on selection_results.
test('assessor scores are stored only on selection results', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);
    pkSThresholdFlow($admin);

    [$schedule, $session] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis SSOT');
    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);
    app(ExamPlacementService::class)->markAttendance($participant, ExamParticipantStatus::Attended, $admin);

    app(SelectionService::class)->recordScores($application, $admin, 80.0, 60.0);

    $selection = pkSSelection($application);

    expect($selection)->not->toBeNull()
        ->and((float) $selection->written_score)->toBe(80.0)
        ->and((float) $selection->interview_score)->toBe(60.0)
        ->and((float) $selection->final_score)->toBe(70.0)
        ->and($participant->fresh()->score)->toBeNull();
});

// 3 + 7. Interview eligibility reads selection_results and ignores legacy participant scores.
test('interview eligibility reads written score from selection results only', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);
    pkSThresholdFlow($admin);

    [$writtenSchedule, $writtenSession] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis SSOT');
    [$interviewSchedule] = pkSScheduleWithSession($admin, ExamType::Interview, 'Wawancara SSOT');

    $participant = app(ExamPlacementService::class)->assign($writtenSession, $application, $admin);
    app(ExamPlacementService::class)->markAttendance($participant, ExamParticipantStatus::Attended, $admin);

    // A legacy participant score alone must not satisfy the threshold.
    $participant->forceFill(['score' => 95])->save();
    expect(app(ExamPlacementService::class)->eligibilityFor($application->fresh(), $interviewSchedule)['eligible'])->toBeFalse();

    // The selection score governs: 80 passes despite a low legacy value…
    app(SelectionService::class)->recordScores($application, $admin, 80.0, null);
    $participant->forceFill(['score' => 10])->save();
    expect(app(ExamPlacementService::class)->eligibilityFor($application->fresh(), $interviewSchedule)['eligible'])->toBeTrue();

    // …and 60 fails despite a high legacy participant score.
    pkSSelection($application)->forceFill(['written_score' => 60])->save();
    $participant->forceFill(['score' => 95])->save();
    $result = app(ExamPlacementService::class)->eligibilityFor($application->fresh(), $interviewSchedule);

    expect($result['eligible'])->toBeFalse()
        ->and($result['reason'])->toContain('belum mencapai batas');
});

// 4. Scoring before attendance is recorded is not lost once attendance happens.
test('score recorded before attendance survives and satisfies eligibility afterwards', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);
    pkSThresholdFlow($admin);

    [$writtenSchedule, $writtenSession] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis SSOT');
    [$interviewSchedule] = pkSScheduleWithSession($admin, ExamType::Interview, 'Wawancara SSOT');
    $participant = app(ExamPlacementService::class)->assign($writtenSession, $application, $admin);

    app(SelectionService::class)->recordScores($application, $admin, 80.0, null);

    expect(app(ExamPlacementService::class)->eligibilityFor($application->fresh(), $interviewSchedule)['eligible'])->toBeFalse()
        ->and((float) pkSSelection($application)->written_score)->toBe(80.0);

    app(ExamPlacementService::class)->markAttendance($participant, ExamParticipantStatus::Attended, $admin);

    expect(app(ExamPlacementService::class)->eligibilityFor($application->fresh(), $interviewSchedule)['eligible'])->toBeTrue()
        ->and($participant->fresh()->score)->toBeNull();
});

// 5. Rescheduling after scoring does not lose the selection score.
test('reschedule after scoring keeps the selection score', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);
    pkSThresholdFlow($admin);

    [, $session] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis SSOT');
    [, $secondSession] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis Pengganti SSOT');
    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);

    app(SelectionService::class)->recordScores($application, $admin, 80.0, null);

    $replacement = app(ExamPlacementService::class)->reschedule($participant, $secondSession, $admin, 'Ruang ujian dipindah');

    expect((float) pkSSelection($application)->written_score)->toBe(80.0)
        ->and($replacement->fresh()->score)->toBeNull();
});

// 6. Attendance changes never alter stored selection scores.
test('attendance status changes do not alter selection scores', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);
    pkSThresholdFlow($admin);

    [, $session] = pkSScheduleWithSession($admin, ExamType::Written, 'Ujian Tulis SSOT');
    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);

    app(SelectionService::class)->recordScores($application, $admin, 80.0, null);
    app(ExamPlacementService::class)->markAttendance($participant, ExamParticipantStatus::Absent, $admin);

    expect((float) pkSSelection($application)->written_score)->toBe(80.0);
});

// 8. An assessor cannot write the other score type.
test('assessors cannot write score types outside their permission', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);

    $pewawancara = pkSUser('pewawancara');
    expect(fn () => app(SelectionService::class)->recordScores($application, $pewawancara, 80.0, null))
        ->toThrow(RuntimeException::class);

    $penguji = pkSUser('penguji_ujian_tulis');
    expect(fn () => app(SelectionService::class)->recordScores($application, $penguji, null, 80.0))
        ->toThrow(RuntimeException::class);

    expect(pkSSelection($application))->toBeNull();
});

// 9. A scoped assessor without assignment is refused by the service.
test('scoped assessor without assignment is refused by the service', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);

    $penguji = pkSUser('penguji_ujian_tulis', scoped: true);
    $penguji->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
        'scope_id' => $application->study_program_choice_1_id,
    ]);

    expect(fn () => app(SelectionService::class)->recordScores($application->fresh(), $penguji->fresh(), 80.0, null))
        ->toThrow(RuntimeException::class);

    StaffAssignment::create([
        'user_id' => $penguji->id,
        'application_id' => $application->id,
        'task_type' => AssignmentTaskType::WrittenExam,
        'status' => AssignmentStatus::Assigned,
    ]);

    app(SelectionService::class)->recordScores($application->fresh(), $penguji->fresh(), 80.0, null);

    expect((float) pkSSelection($application)->written_score)->toBe(80.0);
});

// 10. Decided results stay protected from assessor writes.
test('scores on a decided selection remain protected', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);

    app(SelectionService::class)->decide($application, SelectionStatus::Passed, 80, 90, 'Lulus.', $admin, $application->study_program_choice_1_id);

    expect(fn () => app(SelectionService::class)->recordScores($application->fresh(), $admin, 10.0, null))
        ->toThrow(RuntimeException::class, 'sudah ditetapkan');

    expect((float) pkSSelection($application)->written_score)->toBe(80.0);
});

// 11 + 12. final_score follows the stored components and the audit trail keeps before/after.
test('final score stays consistent and audit trail records before and after values', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);

    app(SelectionService::class)->recordScores($application, $admin, 80.0, null);
    expect((float) pkSSelection($application)->final_score)->toBe(80.0);

    app(SelectionService::class)->recordScores($application->fresh(), $admin, null, 60.0);
    expect((float) pkSSelection($application)->final_score)->toBe(70.0);

    $logs = ActivityLog::query()->where('action', 'selection.scored')->where('application_id', $application->id)
        ->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[0]->metadata['before']['written_score'] ?? null)->toBeNull()
        ->and((float) $logs[0]->metadata['after']['written_score'])->toBe(80.0)
        ->and((float) $logs[1]->metadata['before']['written_score'])->toBe(80.0)
        ->and((float) $logs[1]->metadata['after']['interview_score'])->toBe(60.0)
        ->and((float) $logs[1]->metadata['after']['final_score'])->toBe(70.0);
});

// 13 + 14. Sequential writers from stale instances serialize on the row lock
// without duplicating the selection result or losing the audit trail.
test('stale instance writes serialize into a single selection row with a complete audit trail', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = pkSVerified($camaba, $admin);

    $staleCopy = clone $application;

    app(SelectionService::class)->recordScores($application, $admin, 70.0, null);
    app(SelectionService::class)->recordScores($staleCopy, $admin, 85.0, null);

    expect(SelectionResult::query()->where('application_id', $application->id)->count())->toBe(1)
        ->and((float) pkSSelection($application)->written_score)->toBe(85.0)
        ->and(ActivityLog::query()->where('action', 'selection.scored')->where('application_id', $application->id)->count())->toBe(2);
});
