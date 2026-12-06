<?php

use App\Enums\ApplicationStatus;
use App\Enums\ExamType;
use App\Enums\SelectionFlow;
use App\Enums\SelectionStatus;
use App\Enums\StatusStage;
use App\Livewire\Camaba\NotificationBell;
use App\Livewire\Camaba\Notifications;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\PaymentMethod;
use App\Models\SelectionResult;
use App\Models\StatusHistory;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\ApplicationStatusNotification;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\ExamPlacementService;
use App\Services\ExamScheduleService;
use App\Services\PaymentService;
use App\Services\SelectionFlowService;
use App\Services\SelectionService;
use App\Services\WorkflowService;
use App\Support\NotificationDestination;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P2 regression coverage: applicant notification center (bell + history
 * page), link-destination security, event/recipient audit, human status
 * labels without internal-note leakage, and dashboard consistency.
 */

function p2Notify(User $user, string $title, string $url): DatabaseNotification
{
    $existingIds = $user->notifications()->pluck('id');

    $user->notify(new ApplicationStatusNotification($title, 'Isi untuk '.$title, $url));

    return $user->notifications()->whereNotIn('id', $existingIds)->firstOrFail();
}

function p2TitleCount(User $user, string $title): int
{
    return $user->notifications()->get()->where('data.title', $title)->count();
}

function p2Choose(Application $application): void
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

function p2CompleteDraft(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return $application->fresh();
}

function p2UploadProof(Application $application): void
{
    app(ApplicationService::class)->ensureInvoice($application->fresh());
    $method = PaymentMethod::active()->firstOrFail();
    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        \Illuminate\Http\UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    );
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

// 1. An applicant only ever sees their own notifications.
test('applicant only sees their own notifications', function () {
    $a = makeCamaba();
    $b = makeCamaba();
    p2Notify($a, 'Info Khusus A', route('camaba.dashboard'));
    p2Notify($b, 'Info Khusus B', route('camaba.dashboard'));

    $this->actingAs($a);
    $this->get(route('camaba.notifications'))
        ->assertOk()
        ->assertSee('Info Khusus A')
        ->assertDontSee('Info Khusus B');

    Livewire::test(NotificationBell::class)
        ->assertSee('Info Khusus A')
        ->assertDontSee('Info Khusus B');
});

// 2. The unread badge matches the actual unread data.
test('unread count matches the actual data', function () {
    $a = makeCamaba();
    p2Notify($a, 'Satu', route('camaba.dashboard'));
    $second = p2Notify($a, 'Dua', route('camaba.dashboard'));
    p2Notify($a, 'Tiga', route('camaba.dashboard'));
    $second->markAsRead();

    expect($a->fresh()->unreadNotifications()->count())->toBe(2);

    $this->actingAs($a);
    Livewire::test(NotificationBell::class)
        ->assertSee('Notifikasi (2 belum dibaca)');
});

// 3. One notification can be marked as read.
test('single notification can be marked as read', function () {
    $a = makeCamaba();
    $first = p2Notify($a, 'Pertama', route('camaba.dashboard'));
    $second = p2Notify($a, 'Kedua', route('camaba.dashboard'));

    $this->actingAs($a);
    Livewire::test(NotificationBell::class)->call('markAsRead', $first->id);

    expect($first->fresh()->read_at)->not->toBeNull()
        ->and($second->fresh()->read_at)->toBeNull()
        ->and($a->fresh()->unreadNotifications()->count())->toBe(1);
});

// 4. All of the applicant's own notifications can be marked as read at once.
test('all own notifications can be marked as read at once', function () {
    $a = makeCamaba();
    $b = makeCamaba();
    p2Notify($a, 'A1', route('camaba.dashboard'));
    p2Notify($a, 'A2', route('camaba.dashboard'));
    p2Notify($b, 'B1', route('camaba.dashboard'));

    $this->actingAs($a);
    Livewire::test(Notifications::class)->call('markAllAsRead');

    expect($a->fresh()->unreadNotifications()->count())->toBe(0)
        ->and($b->fresh()->unreadNotifications()->count())->toBe(1);
});

// 5. Another applicant's notification cannot be changed.
test('another applicants notification cannot be changed', function () {
    $a = makeCamaba();
    $b = makeCamaba();
    $bNotification = p2Notify($b, 'Milik B', route('camaba.dashboard'));

    $this->actingAs($a);
    Livewire::test(NotificationBell::class)
        ->call('markAsRead', $bNotification->id)
        ->assertSet('errorMessage', 'Notifikasi tidak ditemukan.')
        ->call('open', $bNotification->id)
        ->assertSet('errorMessage', 'Notifikasi tidak ditemukan.');

    expect($bNotification->fresh()->read_at)->toBeNull();
});

// 6. A notification opens its valid internal destination and is marked read.
test('notification opens its valid internal destination', function () {
    $a = makeCamaba();
    $notification = p2Notify($a, 'Hasil Diumumkan', route('camaba.hasil'));

    $this->actingAs($a);
    Livewire::test(NotificationBell::class)
        ->call('open', $notification->id)
        ->assertRedirect(route('camaba.hasil'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

// 7. Unsafe payload URLs are never followed.
test('unsafe payload urls are never followed', function () {
    expect(NotificationDestination::resolve('https://evil.example/phishing'))->toBe(route('camaba.dashboard'))
        ->and(NotificationDestination::resolve('/admin/applications'))->toBe(route('camaba.dashboard'))
        ->and(NotificationDestination::resolve('javascript:alert(1)'))->toBe(route('camaba.dashboard'))
        ->and(NotificationDestination::resolve(null))->toBe(route('camaba.dashboard'))
        ->and(NotificationDestination::resolve(route('camaba.dokumen')))->toBe(route('camaba.dokumen'))
        ->and(NotificationDestination::resolve('/portal/formulir'))->toBe(route('camaba.formulir'));

    $a = makeCamaba();
    $this->actingAs($a);

    foreach (['https://evil.example/phishing', '/admin/applications'] as $evilUrl) {
        $notification = p2Notify($a, 'Berbahaya', $evilUrl);

        Livewire::test(NotificationBell::class)
            ->call('open', $notification->id)
            ->assertRedirect(route('camaba.dashboard'));
    }
});

// 8. Empty state when there are no notifications.
test('empty state is shown when there are no notifications', function () {
    $a = makeCamaba();
    $this->actingAs($a);

    $this->get(route('camaba.notifications'))
        ->assertOk()
        ->assertSee('Belum ada notifikasi');

    Livewire::test(NotificationBell::class)
        ->assertSee('Belum ada notifikasi');
});

// 9. The history page is paginated instead of loading everything at once.
test('notification history is paginated', function () {
    $a = makeCamaba();

    for ($i = 1; $i <= 25; $i++) {
        $notification = p2Notify($a, 'Notifikasi ke-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), route('camaba.dashboard'));
        DB::table('notifications')->where('id', $notification->id)
            ->update(['created_at' => now()->addMinutes($i)]);
    }

    $this->actingAs($a);

    Livewire::test(Notifications::class)
        ->assertSee('Notifikasi ke-25')
        ->assertDontSee('Notifikasi ke-01')
        ->call('setPage', 3)
        ->assertSee('Notifikasi ke-01')
        ->assertDontSee('Notifikasi ke-25');
});

// 10 + 11. Important events reach exactly the right applicant, exactly once.
test('important events notify the correct applicant exactly once', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $byNegara = makeCamaba();

    // Submission.
    $camaba = makeCamaba();
    $application = p2CompleteDraft($camaba);
    app(ApplicationService::class)->submit($application);

    expect(p2TitleCount($camaba, 'Pendaftaran Diterima'))->toBe(1)
        ->and(p2TitleCount($byNegara, 'Pendaftaran Diterima'))->toBe(0);

    // Re-submitting the same application must not notify again.
    expect(fn () => app(ApplicationService::class)->submit($application->fresh()))
        ->toThrow(RuntimeException::class);
    expect(p2TitleCount($camaba, 'Pendaftaran Diterima'))->toBe(1);

    // Document rejection.
    app(DocumentService::class)->reject($application->fresh()->documents()->firstOrFail(), $admin, 'Perlu diperbaiki.');
    expect(p2TitleCount($camaba, 'Dokumen Perlu Diperbaiki'))->toBe(1)
        ->and(p2TitleCount($byNegara, 'Dokumen Perlu Diperbaiki'))->toBe(0);

    // Payment verification (draft stage).
    $payer = makeCamaba();
    $payApp = app(ApplicationService::class)->draftFor($payer);
    p2Choose($payApp);
    p2UploadProof($payApp);
    $payment = $payApp->fresh()->payment;
    app(PaymentService::class)->verify($payment, $admin);

    expect(p2TitleCount($payer, 'Pembayaran Terverifikasi'))->toBe(1)
        ->and(p2TitleCount($payer, 'Pendaftaran Terverifikasi'))->toBe(0);

    // Payment proof rejection.
    $rejecter = makeCamaba();
    $rejectApp = app(ApplicationService::class)->draftFor($rejecter);
    p2Choose($rejectApp);
    p2UploadProof($rejectApp);
    app(PaymentService::class)->reject($rejectApp->fresh()->payment, $admin, 'Nominal tidak sesuai.');

    expect(p2TitleCount($rejecter, 'Bukti Pembayaran Ditolak'))->toBe(1)
        ->and(p2TitleCount($payer, 'Bukti Pembayaran Ditolak'))->toBe(0);
});

// 10 + 11. Exam publication and result announcement notify once each.
test('exam publication and result announcement notify the applicant once', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $other = makeCamaba();

    // Verified application (same construction as the exam scheduling tests).
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, User::count() + 1);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);
    $application->payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'pending',
    ])->save();
    app(PaymentService::class)->verify($application->payment->fresh(), $admin);
    $application = $application->fresh();

    expect($application->status)->toBe(ApplicationStatus::Verified);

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
        'title' => 'Ujian Tulis Notifikasi',
        'exam_date' => now()->addWeek()->toDateString(),
        'instructions' => 'Bawa kartu ujian.',
    ], $admin);
    $session = $scheduleService->createSession($schedule, [
        'name' => 'Sesi 1',
        'start_time' => '08:00',
        'end_time' => '10:00',
        'location' => 'Kampus UNMARIS',
        'building' => 'Gedung A',
        'room' => 'A-101',
        'capacity' => 10,
        'sort_order' => 1,
    ], $admin);

    app(ExamPlacementService::class)->assign($session, $application, $admin);

    // Assignment to an unpublished schedule must not notify yet.
    expect(p2TitleCount($camaba, 'Jadwal Ujian Terbit'))->toBe(0);

    $scheduleService->publish($schedule, $admin);

    expect(p2TitleCount($camaba, 'Jadwal Ujian Terbit'))->toBe(1)
        ->and(p2TitleCount($other, 'Jadwal Ujian Terbit'))->toBe(0);

    // Result announcement (idempotent: announcing twice notifies once).
    $selectionService = app(SelectionService::class);
    $selectionService->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Lulus.',
        $admin,
        $application->study_program_choice_1_id,
    );
    $selectionService->announce($application->fresh(), $admin);
    $selectionService->announce($application->fresh(), $admin);

    expect(p2TitleCount($camaba, 'Pengumuman Hasil Seleksi'))->toBe(1)
        ->and(p2TitleCount($other, 'Pengumuman Hasil Seleksi'))->toBe(0);
});

// 12. No notification survives a rolled-back business transaction.
test('no notification is sent when the business transaction rolls back', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    // A submission rejected by the blockers sends nothing.
    expect(fn () => app(ApplicationService::class)->submit($application))
        ->toThrow(RuntimeException::class);
    expect($camaba->fresh()->notifications()->count())->toBe(0);

    // A notification written inside a transaction is rolled back with it.
    $workflow = app(WorkflowService::class);
    try {
        DB::transaction(function () use ($workflow, $application) {
            $workflow->notify($application, 'Harus Batal', 'Tidak boleh terkirim.', route('camaba.dashboard'));
            throw new RuntimeException('Gagal di tengah transaksi.');
        });
    } catch (RuntimeException) {
        // expected
    }

    expect(p2TitleCount($camaba, 'Harus Batal'))->toBe(0)
        ->and($camaba->fresh()->notifications()->count())->toBe(0);
});

// 13. History uses human labels, never raw enum values.
test('status history uses human labels', function () {
    $camaba = makeCamaba();
    $application = p2CompleteDraft($camaba);
    $submitted = app(ApplicationService::class)->submit($application);

    StatusHistory::create([
        'application_id' => $submitted->id,
        'stage' => StatusStage::Application->value,
        'from_status' => 'submitted',
        'to_status' => 'under_review',
        'created_at' => now(),
    ]);
    StatusHistory::create([
        'application_id' => $submitted->id,
        'stage' => StatusStage::Payment->value,
        'from_status' => 'pending',
        'to_status' => 'verified',
        'created_at' => now(),
    ]);

    $label = StatusHistory::query()->where('application_id', $submitted->id)
        ->where('to_status', 'under_review')->firstOrFail()->applicantStatusLabel();
    expect($label)->toBe('Sedang Diverifikasi');

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Sedang Diverifikasi')
        ->assertDontSee('under_review')
        ->assertDontSee('>Draf<');
});

// 14. Internal officer notes never leak into the applicant dashboard.
test('internal officer notes do not leak to the applicant dashboard', function () {
    $camaba = makeCamaba();
    $application = p2CompleteDraft($camaba);
    $submitted = app(ApplicationService::class)->submit($application);

    StatusHistory::create([
        'application_id' => $submitted->id,
        'stage' => StatusStage::Selection->value,
        'from_status' => 'pending',
        'to_status' => 'passed',
        'notes' => 'Koreksi keputusan seleksi: CATATANINTERNALRAHASIA bendahara memeriksa mutasi.',
        'created_at' => now(),
    ]);

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertDontSee('CATATANINTERNALRAHASIA')
        ->assertDontSee('Koreksi keputusan seleksi');
});

// 15. Every dashboard condition keeps correct information and actions (draft side).
test('dashboard stays informative and actionable across draft conditions', function () {
    // New account.
    $new = makeCamaba();
    $this->actingAs($new);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Akun Anda berhasil dibuat')
        ->assertSee('Mulai Pendaftaran');

    // Draft with incomplete form.
    $draftUser = makeCamaba();
    $draft = app(ApplicationService::class)->draftFor($draftUser);
    p2Choose($draft);
    app(ApplicationService::class)->ensureInvoice($draft->fresh());
    $this->actingAs($draftUser);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Daftar Langkah Anda')
        ->assertSee('Lengkapi data pribadi')
        ->assertSee('Selesaikan pembayaran pendaftaran')
        ->assertSee('Status Pembayaran')
        ->assertSee('Nomor Tagihan');

    // Payment pending.
    $pendingUser = makeCamaba();
    $pending = p2CompleteDraft($pendingUser, 5);
    $pending->payment->forceFill(['status' => 'pending'])->save();
    $this->actingAs($pendingUser);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Pembayaran menunggu verifikasi panitia')
        ->assertSee('Menunggu Verifikasi');
});

// 15b. Dashboard conditions after submission.
test('dashboard stays informative and actionable after submission', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->submit(p2CompleteDraft($camaba));

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Menunggu pemeriksaan panitia')
        ->assertSee('Menunggu proses verifikasi panitia');

    // Revisi.
    Storage::fake('local');
    app(DocumentService::class)->reject($application->fresh()->documents()->firstOrFail(), $admin, 'Perlu diperbaiki.');
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Perbaiki dokumen yang ditolak panitia')
        ->assertSee('Catatan perbaikan dari panitia');

    // Terverifikasi: menunggu jadwal ujian.
    $verifiedUser = makeCamaba();
    $verified = app(ApplicationService::class)->submit(p2CompleteDraft($verifiedUser, 6));
    $verified->forceFill(['status' => ApplicationStatus::Verified])->save();
    $this->actingAs($verifiedUser);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Pendaftaran terverifikasi panitia')
        ->assertSee('Menunggu jadwal ujian');

    // Hasil diumumkan.
    SelectionResult::updateOrCreate(
        ['application_id' => $verified->id],
        ['status' => SelectionStatus::Passed, 'announced_at' => now()],
    );
    $verified->forceFill(['status' => ApplicationStatus::Accepted])->save();
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Hasil seleksi resmi')
        ->assertSee('Panitia sudah mengumumkan hasil resmi.');
});

// 16. Stepper, checklist, and hero action never contradict each other.
test('stepper checklist and primary action are mutually consistent', function () {
    // Pending payment + incomplete form: stage waits, checklist waits,
    // primary action goes to the form (actionable work first).
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p2Choose($application);
    $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
    $payment->forceFill(['status' => 'pending', 'proof_path' => 'bukti.pdf', 'paid_at' => now()->toDateString()])->save();

    $application = $application->fresh();
    $stages = collect($application->registrationStages())->keyBy('key');
    $checklist = collect($application->actionChecklist())->keyBy('key');

    expect($stages['pembayaran']['state'])->toBe('waiting')
        ->and($checklist['pembayaran']['state'])->toBe('waiting')
        ->and($application->nextAction()['route'])->toBe('camaba.formulir')
        ->and($stages['formulir']['state'])->toBe('current');

    // Submitted: document stage done, review current, checklist waiting,
    // primary action is the committee-review information.
    $submitted = app(ApplicationService::class)->submit(p2CompleteDraft(makeCamaba(), 7));
    $stages = collect($submitted->registrationStages())->keyBy('key');
    $checklist = collect($submitted->actionChecklist())->keyBy('key');

    expect($stages['dokumen']['state'])->toBe('done')
        ->and($stages['pemeriksaan']['state'])->toBe('current')
        ->and($checklist['pemeriksaan']['state'])->toBe('waiting')
        ->and($submitted->nextAction())->toBe([
            'label' => 'Menunggu proses verifikasi panitia',
            'route' => 'camaba.dashboard',
        ]);
});
