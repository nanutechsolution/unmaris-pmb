<?php

use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use App\Livewire\Admin\Reports\PmbReport;
use App\Models\AdmissionWave;
use App\Models\ExamParticipant;
use App\Models\SelectionResult;
use App\Models\StudyProgram;
use App\Services\ExamScheduleService;
use App\Services\PmbReportService;
use Livewire\Livewire;

function laporanBuatPendaftar($admin, array $opts = [])
{
    static $seq = 0;
    $application = app(\App\Services\ApplicationService::class)->draftFor(makeCamaba());
    completeApplicantData($application, ++$seq);
    attachRequiredDocuments($application);
    $application = app(\App\Services\ApplicationService::class)->submit($application);

    $application->forceFill(array_filter([
        'admission_wave_id' => $opts['wave_id'] ?? null,
        'study_program_choice_1_id' => $opts['program_id'] ?? null,
        'status' => $opts['status'] ?? null,
        'created_at' => $opts['created_at'] ?? null,
    ], fn ($v) => $v !== null))->save();

    $application->payment->forceFill([
        'amount' => $opts['amount'] ?? 200000,
        'status' => $opts['payment_status'] ?? 'verified',
        'verified_at' => ($opts['payment_status'] ?? 'verified') === 'verified' ? now() : null,
        'verified_by' => ($opts['payment_status'] ?? 'verified') === 'verified' ? $admin->id : null,
    ])->save();

    return $application->fresh();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('executive totals and applicant filters use actual application rows', function () {
    $admin = makeUser('admin');
    $ti = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();
    $mi = StudyProgram::where('name', 'Manajemen Informatika')->firstOrFail();
    $wave1 = AdmissionWave::query()->firstOrFail();
    $wave2 = AdmissionWave::create([
        'admission_period_id' => $wave1->admission_period_id,
        'name' => 'Gelombang Uji',
        'registration_start' => '2027-03-01',
        'registration_end' => '2027-06-30',
        'is_active' => true,
        'sort_order' => 2,
    ]);

    laporanBuatPendaftar($admin, ['program_id' => $ti->id, 'wave_id' => $wave1->id, 'status' => 'verified', 'payment_status' => 'verified', 'amount' => 200000, 'created_at' => '2026-12-05 09:00:00']);
    laporanBuatPendaftar($admin, ['program_id' => $ti->id, 'wave_id' => $wave2->id, 'status' => 'submitted', 'payment_status' => 'pending', 'amount' => 200000, 'created_at' => '2026-12-20 09:00:00']);
    laporanBuatPendaftar($admin, ['program_id' => $mi->id, 'wave_id' => $wave1->id, 'status' => 'needs_revision', 'payment_status' => 'rejected', 'amount' => 300000, 'created_at' => '2027-01-10 09:00:00']);

    $service = app(PmbReportService::class);

    $summary = $service->executive($admin, []);
    expect($summary['total'])->toBe(3)
        ->and($summary['memenuhi'])->toBe(1)
        ->and($summary['lulus'])->toBe(0);

    expect($service->executive($admin, ['program_id' => $ti->id])['total'])->toBe(2)
        ->and($service->executive($admin, ['wave_id' => $wave2->id])['total'])->toBe(1)
        ->and($service->executive($admin, ['date_from' => '2026-12-01', 'date_to' => '2026-12-31'])['total'])->toBe(2)
        ->and($service->executive($admin, ['status' => 'submitted'])['total'])->toBe(1);

    $byProgram = $service->applicantsByProgram($admin, []);
    expect($byProgram->firstWhere('name', 'Teknik Informatika')['total'])->toBe(2)
        ->and($byProgram->firstWhere('name', 'Manajemen Informatika')['total'])->toBe(1);
});

test('finance totals never double count a payment', function () {
    $admin = makeUser('admin');
    $ti = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();

    laporanBuatPendaftar($admin, ['program_id' => $ti->id, 'payment_status' => 'verified', 'amount' => 200000]);
    laporanBuatPendaftar($admin, ['program_id' => $ti->id, 'payment_status' => 'pending', 'amount' => 200000]);
    laporanBuatPendaftar($admin, ['payment_status' => 'rejected', 'amount' => 300000]);

    $finance = app(PmbReportService::class)->finance($admin, []);

    expect((float) $finance['total_tagihan'])->toBe(700000.0)
        ->and($finance['verified']['amount'])->toBe(200000.0)
        ->and($finance['verified']['count'])->toBe(1)
        ->and($finance['pending']['amount'])->toBe(200000.0)
        ->and($finance['rejected']['amount'])->toBe(300000.0)
        ->and(collect($finance['by_status'])->sum('amount'))->toBe((float) $finance['total_tagihan']);

    expect($finance['by_program']->firstWhere('name', 'Teknik Informatika')['verified_amount'])->toBe(200000.0);
});

test('graduation recap and recorded score averages come from selection rows', function () {
    $admin = makeUser('admin');
    $ti = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();

    $passed = laporanBuatPendaftar($admin, ['program_id' => $ti->id]);
    $failed = laporanBuatPendaftar($admin, ['program_id' => $ti->id]);
    laporanBuatPendaftar($admin, ['program_id' => $ti->id]);

    SelectionResult::create([
        'application_id' => $passed->id, 'status' => 'passed',
        'written_score' => 80, 'interview_score' => 90, 'final_score' => 85,
        'decided_by' => $admin->id, 'decided_at' => now(),
    ]);
    SelectionResult::create([
        'application_id' => $failed->id, 'status' => 'failed',
        'written_score' => 60, 'interview_score' => null, 'final_score' => null,
        'decided_by' => $admin->id, 'decided_at' => now(),
    ]);

    $scheduleService = app(ExamScheduleService::class);
    $schedule = $scheduleService->create([
        'admission_period_id' => \App\Models\AdmissionPeriod::current()->id,
        'admission_wave_id' => null, 'admission_path_id' => null,
        'exam_type' => ExamType::Written->value,
        'title' => 'Ujian Laporan', 'exam_date' => now()->addWeek()->toDateString(), 'instructions' => '-',
    ], $admin);
    $session = $scheduleService->createSession($schedule, [
        'name' => 'Sesi Laporan', 'start_time' => '08:00', 'end_time' => '10:00',
        'location' => 'Kampus', 'building' => 'Gedung A', 'room' => 'A-1', 'capacity' => 10, 'sort_order' => 1,
    ], $admin);
    ExamParticipant::create([
        'exam_session_id' => $session->id, 'application_id' => $passed->id,
        'exam_type' => ExamType::Written->value, 'status' => ExamParticipantStatus::Attended->value,
        'score' => 85, 'assigned_by' => $admin->id, 'assigned_at' => now(),
        'checked_in_at' => now(), 'checked_in_by' => $admin->id,
    ]);

    $service = app(PmbReportService::class);
    $graduation = $service->graduation($admin, []);
    $exam = $service->exam($admin, []);

    expect($graduation['passed'])->toBe(1)
        ->and($graduation['failed'])->toBe(1)
        ->and($graduation['undecided'])->toBe(1)
        ->and($graduation['daftar_ulang'])->toBeNull()
        ->and($exam['written_average'])->toBe(70.0)
        ->and($exam['final_average'])->toBe(85.0)
        ->and($exam['exam_average'])->toBe(85.0);
});

test('payment detail splits cash and transfer transactions with filters and exports', function () {
    $admin = makeUser('admin');
    $ti = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();
    $cash = \App\Models\PaymentMethod::cash()->firstOrFail();
    $transfer = \App\Models\PaymentMethod::transfer()->firstOrFail();

    $cashApplication = laporanBuatPendaftar($admin, [
        'program_id' => $ti->id, 'amount' => 200000, 'payment_status' => 'verified',
    ]);
    $cashPayment = $cashApplication->payment;
    $cashPayment->forceFill([
        'payment_method_id' => $cash->id,
        'paid_at' => '2026-12-10',
        'status' => 'verified',
        'verified_at' => '2026-12-11 09:00:00',
        'verified_by' => $admin->id,
        'receipt_number' => 'KW-CASH-001',
    ])->save();

    $transferApplication = laporanBuatPendaftar($admin, [
        'program_id' => $ti->id, 'amount' => 300000, 'payment_status' => 'verified',
    ]);
    $transferPayment = $transferApplication->payment;
    $transferPayment->forceFill([
        'payment_method_id' => $transfer->id,
        'paid_at' => '2027-01-05',
        'status' => 'verified',
        'verified_at' => '2027-01-06 10:00:00',
        'verified_by' => $admin->id,
        'receipt_number' => 'KW-TRANSFER-001',
    ])->save();

    $service = app(PmbReportService::class);
    $summary = $service->paymentSummary($admin, []);

    expect($summary['total_count'])->toBe(2)
        ->and($summary['cash_count'])->toBe(1)
        ->and($summary['cash_amount'])->toBe(200000.0)
        ->and($summary['transfer_count'])->toBe(1)
        ->and($summary['transfer_amount'])->toBe(300000.0);

    $cashRows = $service->paymentTransactions($admin, ['payment_type' => 'cash'], 15);
    expect($cashRows->total())->toBe(1)
        ->and($cashRows->first()->id)->toBe($cashPayment->id);

    $byDate = $service->paymentTransactions($admin, [
        'paid_from' => '2026-12-01', 'paid_to' => '2026-12-31',
    ], 15);
    expect($byDate->total())->toBe(1)
        ->and($byDate->first()->id)->toBe($cashPayment->id);

    $bySearch = $service->paymentTransactions($admin, ['search' => 'KW-TRANSFER-001'], 15);
    expect($bySearch->total())->toBe(1)
        ->and($bySearch->first()->id)->toBe($transferPayment->id);

    $this->actingAs($admin);

    Livewire::test(PmbReport::class)
        ->set('tab', 'rincian_pembayaran')
        ->assertSee('Rincian Pembayaran Tunai & Transfer')
        ->assertSee($cashPayment->invoice_number)
        ->assertSee($transferPayment->invoice_number)
        ->set('paymentType', 'cash')
        ->assertSee($cashPayment->invoice_number)
        ->assertDontSee($transferPayment->invoice_number)
        ->assertSee('Kuitansi PDF');

    $pdf = $this->get(route('admin.reports.pmb.export', [
        'report' => 'rincian_pembayaran', 'format' => 'pdf', 'payment_type' => 'cash',
    ]));
    $pdf->assertOk();
    expect(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');

    $csv = $this->get(route('admin.reports.pmb.export', [
        'report' => 'rincian_pembayaran', 'format' => 'csv', 'payment_type' => 'cash',
    ]));
    $csv->assertOk();
    $content = $csv->streamedContent();
    expect($content)->toContain('KW-CASH-001')
        ->not->toContain('KW-TRANSFER-001');
});

test('report page is forbidden for applicants and finance is locked without payments permission', function () {
    $this->actingAs(makeCamaba());
    $this->get(route('admin.reports.pmb'))->assertForbidden();

    $officer = makeUser('akademik');
    $this->actingAs($officer);

    $this->get(route('admin.reports.pmb'))->assertOk()->assertSee('Laporan PMB');

    Livewire::test(PmbReport::class)
        ->set('tab', 'keuangan')
        ->assertSee('Bagian keuangan terkunci');

    Livewire::test(PmbReport::class)
        ->set('tab', 'rincian_pembayaran')
        ->assertSee('Bagian rincian pembayaran terkunci');

    $this->get(route('admin.reports.pmb.export', [
        'report' => 'keuangan', 'format' => 'csv',
    ]))->assertForbidden();

    $this->get(route('admin.reports.pmb.export', [
        'report' => 'rincian_pembayaran', 'format' => 'csv',
    ]))->assertForbidden();
});

test('exports stream csv xlsx and pdf downloads from actual rows', function () {
    $admin = makeUser('admin');
    $ti = StudyProgram::where('name', 'Teknik Informatika')->firstOrFail();
    laporanBuatPendaftar($admin, ['program_id' => $ti->id]);

    $this->actingAs($admin);

    $csv = $this->get(route('admin.reports.pmb.export', ['report' => 'pendaftar', 'format' => 'csv']));
    $csv->assertOk();
    expect($csv->streamedContent())->toContain('Teknik Informatika');

    $xlsx = $this->get(route('admin.reports.pmb.export', ['report' => 'pendaftar', 'format' => 'xlsx']));
    $xlsx->assertOk();
    expect($xlsx->headers->get('content-disposition'))->toContain('.xlsx');

    $pdf = $this->get(route('admin.reports.pmb.export', ['report' => 'pendaftar', 'format' => 'pdf']));
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');
    expect(substr((string) $pdf->getContent(), 0, 4))->toBe('%PDF');
});

test('empty database renders zeroed executive summary', function () {
    $admin = makeUser('admin');

    $summary = app(PmbReportService::class)->executive($admin, []);
    expect($summary['total'])->toBe(0)
        ->and($summary['conversion'])->toBe(0.0);

    $this->actingAs($admin);
    $this->get(route('admin.reports.pmb'))
        ->assertOk()
        ->assertSee('Belum ada data pendaftaran pada filter ini.');
});
