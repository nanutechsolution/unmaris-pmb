<?php

use App\Enums\ExamParticipantStatus;
use App\Enums\ExamScheduleStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Livewire\Admin\Exam\Attendance as ExamAttendance;
use App\Livewire\Admin\Exam\Participants as ExamParticipants;
use App\Livewire\Admin\Exam\Schedules as ExamSchedules;
use App\Livewire\Admin\Exam\Settings as ExamSettings;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\ExamParticipant;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\ExamPlacementService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionFlowService;
use App\Services\SelectionService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function examVerifiedApplication(User $camaba): Application
{
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);

    $application = $service->draftFor($camaba);
    completeApplicantData($application, User::count() + 1);
    attachRequiredDocuments($application, 'approved');
    $application = $service->submit($application);

    $application->payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'pending',
    ])->save();

    app(PaymentService::class)->verify($application->payment->fresh(), $admin);

    return $application->fresh(['admissionPeriod', 'admissionWave', 'admissionPath', 'user']);
}

function examMakeSchedule(array $overrides = []): ExamSchedule
{
    return app(ExamScheduleService::class)->create(array_merge([
        'admission_period_id' => AdmissionPeriod::current()->id,
        'admission_wave_id' => null,
        'admission_path_id' => null,
        'exam_type' => ExamType::Written->value,
        'title' => 'Ujian Tulis Gelombang 1',
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu ujian dan KTP asli.',
    ], $overrides), makeUser('admin'));
}

function examMakeSession(ExamSchedule $schedule, array $overrides = []): ExamSession
{
    return app(ExamScheduleService::class)->createSession($schedule, array_merge([
        'name' => 'Sesi 1',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung A',
        'room' => 'A-101',
        'capacity' => 10,
        'sort_order' => 1,
    ], $overrides), makeUser('admin'));
}

function examSetFlow(AdmissionPeriod $period, array $data, ?AdmissionPath $path = null): void
{
    app(SelectionFlowService::class)->updateSetting($period, $path, array_merge([
        'selection_flow' => SelectionFlow::WrittenThenInterview->value,
        'written_pass_enabled' => false,
        'written_pass_score' => null,
        'written_weight' => null,
        'interview_weight' => null,
    ], $data), makeUser('admin'));
}

function examPublish(ExamSchedule $schedule, ?User $actor = null): ExamSchedule
{
    return app(ExamScheduleService::class)->publish($schedule, $actor ?? makeUser('admin'));
}

test('written only flow allows written exam and rejects an interview placement', function () {
    $period = AdmissionPeriod::current();
    examSetFlow($period, ['selection_flow' => SelectionFlow::WrittenOnly->value]);

    $camaba = makeCamaba();
    $application = examVerifiedApplication($camaba);

    $written = examMakeSchedule(['exam_type' => ExamType::Written->value]);
    $writtenSession = examMakeSession($written);

    $participant = app(ExamPlacementService::class)->assign($writtenSession, $application, makeUser('admin'));
    expect($participant->status)->toBe(ExamParticipantStatus::Scheduled);

    $interview = examMakeSchedule(['exam_type' => ExamType::Interview->value, 'title' => 'Wawancara']);
    $interviewSession = examMakeSession($interview);

    expect(fn () => app(ExamPlacementService::class)->assign($interviewSession, $application, makeUser('admin')))
        ->toThrow(RuntimeException::class, 'Alur seleksi tidak membutuhkan wawancara.');
});

test('interview only flow allows interview without a written exam', function () {
    $period = AdmissionPeriod::current();
    examSetFlow($period, ['selection_flow' => SelectionFlow::InterviewOnly->value]);

    $application = examVerifiedApplication(makeCamaba());
    $interview = examMakeSchedule(['exam_type' => ExamType::Interview->value, 'title' => 'Wawancara']);
    $session = examMakeSession($interview);

    $participant = app(ExamPlacementService::class)->assign($session, $application, makeUser('admin'));

    expect($participant->exam_type)->toBe(ExamType::Interview)
        ->and($participant->status)->toBe(ExamParticipantStatus::Scheduled);
});

test('written then interview flow requires attendance at the written exam', function () {
    $period = AdmissionPeriod::current();
    examSetFlow($period, [
        'selection_flow' => SelectionFlow::WrittenThenInterview->value,
        'written_pass_enabled' => true,
        'written_pass_score' => 70,
    ]);

    $application = examVerifiedApplication(makeCamaba());

    $interview = examMakeSchedule(['exam_type' => ExamType::Interview->value, 'title' => 'Wawancara']);
    $interviewSession = examMakeSession($interview);

    expect(fn () => app(ExamPlacementService::class)->assign($interviewSession, $application, makeUser('admin')))
        ->toThrow(RuntimeException::class, 'belum menghadiri ujian tulis');

    $written = examMakeSchedule();
    $writtenSession = examMakeSession($written);
    $service = app(ExamPlacementService::class);
    $writtenParticipant = $service->assign($writtenSession, $application, makeUser('admin'));

    expect($service->eligibilityFor($application->fresh(), $interview)['eligible'])->toBeFalse();

    $service->markAttendance($writtenParticipant, ExamParticipantStatus::Attended, makeUser('admin'));
    app(SelectionService::class)->recordScores($application->fresh(), makeUser('admin'), 80.0, null);

    expect($service->eligibilityFor($application->fresh(), $interview)['eligible'])->toBeTrue();

    $interviewParticipant = $service->assign($interviewSession, $application, makeUser('admin'));
    expect($interviewParticipant->exam_type)->toBe(ExamType::Interview);
});

test('path level override changes the effective selection flow', function () {
    $period = AdmissionPeriod::current();

    $path = AdmissionPath::create([
        'code' => 'prestasi',
        'name' => 'Prestasi',
        'description' => 'Jalur prestasi',
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $application = examVerifiedApplication(makeCamaba());
    $application->forceFill(['admission_path_id' => $path->id])->save();

    examSetFlow($period, ['selection_flow' => SelectionFlow::WrittenOnly->value]);
    examSetFlow($period, ['selection_flow' => SelectionFlow::InterviewOnly->value], $path);

    $flow = app(SelectionFlowService::class)->flowFor($application->fresh());

    expect($flow)->toBe(SelectionFlow::InterviewOnly)
        ->and(app(SelectionFlowService::class)->flowFor($application->fresh())->requiresWritten())->toBeFalse();
});

test('interview eligibility follows configurable minimum score and can be disabled', function () {
    $period = AdmissionPeriod::current();
    examSetFlow($period, [
        'selection_flow' => SelectionFlow::WrittenThenInterview->value,
        'written_pass_enabled' => true,
        'written_pass_score' => 70,
    ]);

    $application = examVerifiedApplication(makeCamaba());
    $written = examMakeSchedule();
    $session = examMakeSession($written);
    $service = app(ExamPlacementService::class);

    $participant = $service->assign($session, $application, makeUser('admin'));
    $service->markAttendance($participant, ExamParticipantStatus::Attended, makeUser('admin'));
    app(SelectionService::class)->recordScores($application->fresh(), makeUser('admin'), 60.0, null);

    expect($service->eligibilityFor($application->fresh(), examMakeSchedule(['exam_type' => ExamType::Interview->value]))['eligible'])
        ->toBeFalse();

    examSetFlow($period, [
        'selection_flow' => SelectionFlow::WrittenThenInterview->value,
        'written_pass_enabled' => false,
    ]);

    expect($service->eligibilityFor($application->fresh(), examMakeSchedule(['exam_type' => ExamType::Interview->value]))['eligible'])
        ->toBeTrue();
});

test('administrator can create schedule and session through livewire', function () {
    $admin = makeUser('admin');
    $period = AdmissionPeriod::current();

    Livewire::actingAs($admin)
        ->test(ExamSchedules::class)
        ->call('create')
        ->set('form.admission_period_id', $period->id)
        ->set('form.exam_type', ExamType::Written->value)
        ->set('form.title', 'Ujian Tulis Livewire')
        ->set('form.exam_date', '2027-02-10')
        ->set('form.instructions', 'Datang tepat waktu.')
        ->call('save')
        ->assertHasNoErrors();

    $schedule = ExamSchedule::where('title', 'Ujian Tulis Livewire')->firstOrFail();
    expect($schedule->status)->toBe(ExamScheduleStatus::Draft)
        ->and($schedule->created_by)->toBe($admin->id);

    Livewire::actingAs($admin)
        ->test(ExamSchedules::class)
        ->call('selectSchedule', $schedule->id)
        ->set('sessionForm.name', 'Sesi Pagi')
        ->set('sessionForm.start_time', '08:00')
        ->set('sessionForm.end_time', '10:00')
        ->set('sessionForm.location', 'Kampus')
        ->set('sessionForm.building', 'Gedung B')
        ->set('sessionForm.room', 'B-201')
        ->set('sessionForm.capacity', 25)
        ->call('saveSession')
        ->assertHasNoErrors();

    $session = ExamSession::where('exam_schedule_id', $schedule->id)->firstOrFail();
    expect($session->name)->toBe('Sesi Pagi')
        ->and($session->capacity)->toBe(25);
});

test('admin can place a participant manually through livewire', function () {
    $admin = makeUser('admin');
    $application = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    examPublish($schedule);

    Livewire::actingAs($admin)
        ->test(ExamParticipants::class)
        ->set('scheduleId', $schedule->id)
        ->set('sessionId', $session->id)
        ->call('assign', $application->id)
        ->assertHasNoErrors();

    $this->assertDatabaseHas('exam_participants', [
        'exam_session_id' => $session->id,
        'application_id' => $application->id,
        'status' => ExamParticipantStatus::Scheduled->value,
    ]);
});

test('automatic placement previews and respects session capacity', function () {
    $admin = makeUser('admin');
    $first = examVerifiedApplication(makeCamaba());
    $second = examVerifiedApplication(makeCamaba());

    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule, ['capacity' => 1]);
    examPublish($schedule);

    $service = app(ExamPlacementService::class);
    $preview = $service->previewAutoPlacement($schedule, []);

    expect($preview['total_assignable'])->toBe(1)
        ->and($preview['total_skipped'])->toBe(1)
        ->and(ExamParticipant::count())->toBe(0);

    $result = $service->autoPlace($schedule, [], $admin);

    expect($result['assigned'])->toBe(1)
        ->and($result['skipped'])->toHaveCount(1)
        ->and(ExamParticipant::count())->toBe(1)
        ->and(ExamParticipant::first()->application_id)->toBeIn([$first->id, $second->id]);
});

test('capacity is enforced and no row is written when a session is full', function () {
    $first = examVerifiedApplication(makeCamaba());
    $second = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule, ['capacity' => 1]);
    $service = app(ExamPlacementService::class);

    $service->assign($session, $first, makeUser('admin'));

    expect(fn () => $service->assign($session, $second, makeUser('admin')))
        ->toThrow(RuntimeException::class, 'Kapasitas sesi sudah penuh.');

    expect(ExamParticipant::where('exam_session_id', $session->id)->count())->toBe(1);
});

test('an application cannot have two active placements for the same exam type', function () {
    $application = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $firstSession = examMakeSession($schedule, ['name' => 'Sesi A', 'capacity' => 5]);
    $secondSession = examMakeSession($schedule, ['name' => 'Sesi B', 'start_time' => '11:00', 'end_time' => '13:00', 'capacity' => 5]);
    $service = app(ExamPlacementService::class);

    $service->assign($firstSession, $application, makeUser('admin'));

    expect(fn () => $service->assign($secondSession, $application, makeUser('admin')))
        ->toThrow(RuntimeException::class, 'sudah memiliki penempatan aktif');

    expect(ExamParticipant::where('application_id', $application->id)->count())->toBe(1);
});

test('reschedule keeps the old placement and writes history', function () {
    $application = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $firstSession = examMakeSession($schedule, ['name' => 'Sesi A', 'capacity' => 5]);
    $secondSession = examMakeSession($schedule, ['name' => 'Sesi B', 'start_time' => '11:00', 'end_time' => '13:00', 'capacity' => 5]);
    examPublish($schedule);
    $service = app(ExamPlacementService::class);
    $admin = makeUser('admin');

    $old = $service->assign($firstSession, $application, $admin);
    $new = $service->reschedule($old, $secondSession, $admin, 'Bentrok jadwal kuliah.');

    $old->refresh();

    expect($old->status)->toBe(ExamParticipantStatus::Rescheduled)
        ->and($old->replaced_by_id)->toBe($new->id)
        ->and($new->status)->toBe(ExamParticipantStatus::Scheduled)
        ->and($new->exam_session_id)->toBe($secondSession->id)
        ->and($old->histories()->where('to_status', 'rescheduled')->where('reason', 'Bentrok jadwal kuliah.')->exists())->toBeTrue()
        ->and(ExamParticipant::where('application_id', $application->id)->count())->toBe(2);
});

test('cancelling a schedule requires a reason and notifies participants', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = examVerifiedApplication($camaba);
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    examPublish($schedule);
    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);

    $before = $camaba->notifications()->count();

    Livewire::actingAs($admin)
        ->test(ExamSchedules::class)
        ->call('cancelSchedule', $schedule->id)
        ->assertHasErrors('reason');

    expect($schedule->fresh()->status)->toBe(ExamScheduleStatus::Published);

    Livewire::actingAs($admin)
        ->test(ExamSchedules::class)
        ->set('reason', 'Gedung tidak dapat digunakan.')
        ->call('cancelSchedule', $schedule->id)
        ->assertHasNoErrors();

    expect($schedule->fresh()->status)->toBe(ExamScheduleStatus::Cancelled)
        ->and($participant->fresh()->status)->toBe(ExamParticipantStatus::Cancelled)
        ->and($camaba->notifications()->count())->toBe($before + 1);
});

test('attendance records the actor, timestamp, and history through livewire', function () {
    $admin = makeUser('admin');
    $application = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    examPublish($schedule);
    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);

    Livewire::actingAs($admin)
        ->test(ExamAttendance::class)
        ->set('scheduleId', $schedule->id)
        ->set('notes', 'Hadir tepat waktu.')
        ->call('mark', $participant->id, ExamParticipantStatus::Attended->value)
        ->assertHasNoErrors();

    $participant->refresh();

    expect($participant->status)->toBe(ExamParticipantStatus::Attended)
        ->and($participant->checked_in_by)->toBe($admin->id)
        ->and($participant->checked_in_at)->not->toBeNull()
        ->and($participant->histories()->where('to_status', 'attended')->exists())->toBeTrue();
});

test('publishing a schedule notifies only its placed participants', function () {
    $camaba = makeCamaba();
    $application = examVerifiedApplication($camaba);
    $other = makeCamaba();

    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    $before = $camaba->notifications()->count();
    app(ExamPlacementService::class)->assign($session, $application, makeUser('admin'));

    expect($camaba->notifications()->count())->toBe($before);

    examPublish($schedule);

    $notification = $camaba->notifications()
        ->where('data->title', 'Jadwal Ujian Terbit')
        ->latest('id')
        ->first();

    expect($camaba->notifications()->count())->toBe($before + 1)
        ->and($notification)->not->toBeNull()
        ->and($notification->data['title'])->toBe('Jadwal Ujian Terbit')
        ->and($notification->data['url'])->toBe(route('camaba.exam-schedule'))
        ->and($other->notifications()->count())->toBe(0);
});

test('camaba sees only their own exam schedule and cannot download another card', function () {
    $owner = makeCamaba();
    $application = examVerifiedApplication($owner);
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    examPublish($schedule);
    $participant = app(ExamPlacementService::class)->assign($session, $application, makeUser('admin'));

    $this->actingAs($owner)
        ->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Ujian Tulis Gelombang 1')
        ->assertSee('Kampus UNMARIS')
        ->assertSee('Gedung A');

    $this->get(route('camaba.exam-card', $participant))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $other = makeCamaba();
    $this->actingAs($other)
        ->get(route('camaba.exam-card', $participant))
        ->assertForbidden();
});

test('exam card is unavailable until the schedule is published', function () {
    $camaba = makeCamaba();
    $application = examVerifiedApplication($camaba);
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    $participant = app(ExamPlacementService::class)->assign($session, $application, makeUser('admin'));

    $this->actingAs($camaba)
        ->get(route('camaba.exam-card', $participant))
        ->assertNotFound();

    examPublish($schedule);

    $this->get(route('camaba.exam-card', $participant))->assertOk();
});

test('exam routes are available to admin and academic staff but not finance staff', function () {
    foreach (['admin', 'akademik'] as $role) {
        $user = makeUser($role);
        $this->actingAs($user);

        foreach ([
            'admin.exam.settings',
            'admin.exam.schedules.index',
            'admin.exam.participants',
            'admin.exam.attendance',
        ] as $route) {
            expect($this->get(route($route))->status(), $role.' '.$route)->toBe(200);
        }
    }

    $this->actingAs(makeUser('keuangan'));

    foreach ([
        'admin.exam.settings',
        'admin.exam.schedules.index',
        'admin.exam.participants',
        'admin.exam.attendance',
    ] as $route) {
        expect($this->get(route($route))->status(), 'keuangan '.$route)->toBe(403);
    }
});

test('selection flow settings can be saved through the admin livewire page', function () {
    $admin = makeUser('admin');
    $period = AdmissionPeriod::current();

    Livewire::actingAs($admin)
        ->test(ExamSettings::class)
        ->set('periodId', $period->id)
        ->set('pathId', '')
        ->set('selection_flow', SelectionFlow::InterviewOnly->value)
        ->set('written_pass_enabled', false)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('admission_selection_settings', [
        'admission_period_id' => $period->id,
        'admission_path_id' => null,
        'selection_flow' => SelectionFlow::InterviewOnly->value,
    ]);
});

test('a second automatic placement run does not duplicate active placements', function () {
    $admin = makeUser('admin');
    examVerifiedApplication(makeCamaba());
    examVerifiedApplication(makeCamaba());
    examVerifiedApplication(makeCamaba());

    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule, ['capacity' => 2]);
    examPublish($schedule);
    $service = app(ExamPlacementService::class);

    $first = $service->autoPlace($schedule, [], $admin);
    $second = $service->autoPlace($schedule, [], $admin);

    expect($first['assigned'])->toBe(2)
        ->and($second['assigned'])->toBe(0)
        ->and(ExamParticipant::where('status', ExamParticipantStatus::Scheduled->value)->count())->toBe(2)
        ->and(ExamParticipant::where('exam_session_id', $session->id)->count())->toBe(2);
});

test('audit log records schedule and participant changes with before after and reason', function () {
    $admin = makeUser('admin');
    $application = examVerifiedApplication(makeCamaba());
    $schedule = examMakeSchedule();
    $session = examMakeSession($schedule);
    examPublish($schedule, $admin);

    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin);
    $second = examMakeSession($schedule, ['name' => 'Sesi 2', 'start_time' => '11:00', 'end_time' => '13:00']);
    app(ExamPlacementService::class)->reschedule($participant, $second, $admin, 'Perubahan ruang ujian.');

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'exam.schedule.published',
        'user_id' => $admin->id,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'exam.participant.rescheduled',
        'user_id' => $admin->id,
    ]);

    $rescheduleLog = DB::table('activity_logs')->where('action', 'exam.participant.rescheduled')->latest('id')->first();
    $metadata = json_decode($rescheduleLog->metadata, true);

    expect($metadata['reason'])->toBe('Perubahan ruang ujian.')
        ->and($metadata['from_session_id'])->toBe($session->id)
        ->and($metadata['to_session_id'])->toBe($second->id);
});
