<?php

use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Enums\SelectionStatus;
use App\Models\AdmissionPeriod;
use App\Models\ExamParticipant;
use App\Models\User;
use App\Policies\ExamParticipantPolicy;
use App\Services\ApplicationService;
use App\Services\ExamPlacementService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionFlowService;
use App\Services\SelectionService;

/*
 * P3 Paket 5 regression coverage: exam participant notes are internal
 * operational records and must never render on the applicant exam page
 * (F-09, Option A — no schema/data changes, reasons still delivered via
 * notifications), while selection decision notes remain the applicant-
 * facing channel shown only after announcement (F-16).
 */

function pk5VerifiedApplication(User $camaba, User $admin): \App\Models\Application
{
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

    return $application->fresh();
}

/** @return array{0: User, 1: User, 2: \App\Models\Application, 3: \App\Models\ExamSchedule, 4: \App\Models\ExamSession, 5: ExamParticipant} */
function pk5PublishedPlacement(User $camaba, User $admin, ?string $assignNotes = null, string $title = 'Ujian Tulis Paket 5'): array
{
    $application = pk5VerifiedApplication($camaba, $admin);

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
        'title' => $title,
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu ujian.',
    ], $admin);
    $session = $scheduleService->createSession($schedule, [
        'name' => 'Sesi Paket 5',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung A',
        'room' => 'A-101',
        'capacity' => 10,
        'sort_order' => 1,
    ], $admin);

    $participant = app(ExamPlacementService::class)->assign($session, $application, $admin, $assignNotes);
    $scheduleService->publish($schedule, $admin);

    return [$admin, $camaba, $application->fresh(), $schedule->fresh(), $session->fresh(), $participant->fresh()];
}

function pk5Notification(User $user, string $title): ?string
{
    $notification = $user->notifications()->get()->firstWhere('data.title', $title);

    return $notification?->data['message'] ?? null;
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

// F-09: internal participant notes never render on the applicant exam page.
test('participant notes are not rendered on the applicant exam page history', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    [$admin, $camaba, $application, $schedule, $session, $participant] = pk5PublishedPlacement(
        $camaba,
        $admin,
        'CATATANINTERNALXYZ urus di belakang layar',
    );

    app(ExamPlacementService::class)->markAttendance($participant, ExamParticipantStatus::Absent, $admin);

    expect($participant->fresh()->notes)->toBe('CATATANINTERNALXYZ urus di belakang layar');

    $this->actingAs($camaba);
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertSee('Sesi Paket 5')
        ->assertDontSee('CATATANINTERNALXYZ');
});

// F-09: attendance notes stay stored and readable by authorized staff.
test('attendance notes remain stored and readable by authorized staff', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    [, , , , , $participant] = pk5PublishedPlacement($camaba, $admin);

    app(ExamPlacementService::class)->markAttendance(
        $participant,
        ExamParticipantStatus::Attended,
        $admin,
        'Hadir terlambat sepuluh menit',
    );

    expect($participant->fresh()->notes)->toBe('Hadir terlambat sepuluh menit')
        ->and(app(ExamParticipantPolicy::class)->view($admin, $participant->fresh()))->toBeTrue();

    $this->actingAs($camaba);
    $this->get(route('camaba.exam-schedule'))
        ->assertOk()
        ->assertDontSee('Hadir terlambat sepuluh menit');
});

// F-09: reschedule reasons are still delivered through notifications.
test('reschedule reason is still delivered through the existing notification', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    [, , $application, $schedule, $session, $participant] = pk5PublishedPlacement($camaba, $admin);

    $scheduleService = app(ExamScheduleService::class);
    $secondSchedule = $scheduleService->create([
        'admission_period_id' => AdmissionPeriod::current()->id,
        'admission_wave_id' => null,
        'admission_path_id' => null,
        'exam_type' => ExamType::Written->value,
        'title' => 'Sesi Pengganti Paket 5',
        'exam_date' => now()->addDays(2)->toDateString(),
        'instructions' => 'Bawa kartu ujian.',
    ], $admin);
    $secondSession = $scheduleService->createSession($secondSchedule, [
        'name' => 'Sesi Pengganti',
        'start_time' => '13:00',
        'end_time' => '15:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung B',
        'room' => 'B-201',
        'capacity' => 10,
        'sort_order' => 1,
    ], $admin);
    $scheduleService->publish($secondSchedule, $admin);

    app(ExamPlacementService::class)->reschedule($participant, $secondSession, $admin, 'Ruang ujian dipindah karena renovasi gedung');

    expect(pk5Notification($camaba, 'Jadwal Ujian Diubah'))->toContain('Ruang ujian dipindah karena renovasi gedung')
        ->and($participant->fresh()->notes)->toBe('Ruang ujian dipindah karena renovasi gedung');
});

// F-09: cancellation reasons are still delivered through notifications.
test('cancellation reason is still delivered through the existing notification', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    [, , , $schedule, , $participant] = pk5PublishedPlacement($camaba, $admin);

    app(ExamScheduleService::class)->cancel($schedule, $admin, 'Jadwal dibatalkan karena cuaca buruk');

    expect(pk5Notification($camaba, 'Jadwal Ujian Dibatalkan'))->toContain('Jadwal dibatalkan karena cuaca buruk')
        ->and($participant->fresh()->notes)->toBe('Jadwal dibatalkan: Jadwal dibatalkan karena cuaca buruk');
});

// F-16: decision notes are hidden before announcement and shown after.
test('decision notes are hidden before announcement and shown after', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    app(PaymentService::class)->verify($application->payment, $admin);
    $application = $application->fresh();

    $service = app(SelectionService::class);
    $service->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Selamat datang di program pilihan pertama Anda.',
        $admin,
        $application->study_program_choice_1_id,
    );

    $this->actingAs($camaba);
    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertDontSee('Selamat datang di program pilihan pertama Anda.');

    $service->announce($application->fresh(), $admin);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Selamat, Anda Lulus!')
        ->assertSee('Selamat datang di program pilihan pertama Anda.');
});

// F-16: corrections reset the announcement and internal reasons never leak.
test('correction resets announcement and internal reasons never leak to the applicant', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);
    app(PaymentService::class)->verify($application->payment, $admin);
    $application = $application->fresh();

    $service = app(SelectionService::class);
    $service->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Catatan publik pertama.',
        $admin,
        $application->study_program_choice_1_id,
    );
    $service->announce($application->fresh(), $admin);

    $service->decide(
        $application->fresh(),
        SelectionStatus::Failed,
        40,
        40,
        'Keputusan diperbarui setelah peninjauan berkas.',
        $admin,
        null,
        'Alasan koreksi internal ABC123',
    );

    // Correction resets the announcement: nothing applicant-facing leaks.
    expect($application->fresh()->selection->announced_at)->toBeNull();

    $this->actingAs($camaba);
    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertDontSee('ABC123')
        ->assertDontSee('Keputusan diperbarui setelah peninjauan berkas.')
        ->assertDontSee('Koreksi keputusan seleksi');

    $service->announce($application->fresh(), $admin);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Keputusan diperbarui setelah peninjauan berkas.')
        ->assertDontSee('ABC123')
        ->assertDontSee('Koreksi keputusan seleksi');
});
