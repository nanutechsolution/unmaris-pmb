<?php

use App\Enums\PaymentStatus;
use App\Enums\ReferralCommissionStatus;
use App\Livewire\Admin\Applications\Show as AdminShow;
use App\Livewire\Camaba\Payment as CamabaPayment;
use App\Livewire\Camaba\Start;
use App\Models\ActivityLog;
use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use App\Services\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function refInternalStartData(array $overrides = []): array
{
    return array_merge([
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ], $overrides);
}

test('applicant fills media source including required notes for lainnya', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    Livewire::test(Start::class)
        ->set('admission_path_id', AdmissionPath::query()->where('code', 'reguler')->value('id'))
        ->set('study_program_choice_1_id', StudyProgram::query()->where('code', 'teknik-informatika')->value('id'))
        ->set('registration_source', 'lainnya')
        ->call('confirm')
        ->assertHasErrors('registration_source_notes')
        ->set('registration_source_notes', 'Dari guru BK di sekolah')
        ->call('confirm')
        ->assertHasNoErrors();

    $application = Application::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($application->registration_source)->toBe('lainnya')
        ->and($application->registration_source_notes)->toBe('Dari guru BK di sekolah')
        ->and($application->referrer_name)->toBeNull();
});

test('officer records referrer from admin detail and applicant portal never shows it', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());

    $this->actingAs($admin);
    $category = ReferralCategory::query()->where('name', 'Tenaga Kependidikan / Pegawai')->firstOrFail();

    Livewire::test(AdminShow::class, ['application' => $application])
        ->set('referrerName', 'Bapak Satpam')
        ->set('referralCategoryId', $category->id)
        ->set('referrerIdentity', '081200000000')
        ->set('referrerInternalId', 'SATPAM-01')
        ->set('referrerNotes', 'Mengantar langsung ke sekretariat')
        ->set('referrerVerified', true)
        ->call('saveReferrer')
        ->assertHasNoErrors();

    $application->refresh();

    expect($application->referrer_name)->toBe('Bapak Satpam')
        ->and($application->referral_category_name)->toBe('Tenaga Kependidikan / Pegawai')
        ->and($application->referrer_internal_id)->toBe('SATPAM-01')
        ->and($application->referrer_recorded_by)->toBe($admin->id)
        ->and($application->referrer_verified_at)->not->toBeNull();

    // The applicant portal shows only the media source, never the referrer.
    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Instagram')
        ->assertDontSee('Bapak Satpam');

    $this->get(route('camaba.mulai'))
        ->assertOk()
        ->assertDontSee('Nama Pemberi Referensi');
});

test('historical referrer and legacy source values remain readable and editable by officers', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);

    $application = $service->startApplication($camaba, refInternalStartData());
    $legacyCategory = ReferralCategory::query()->where('name', 'Dosen')->firstOrFail();
    $application->forceFill([
        'registration_source' => 'rekomendasi_mahasiswa',
        'referrer_name' => 'Pendaftar Lama',
        'referral_category_id' => $legacyCategory->id,
        'referral_category_name' => 'Dosen',
    ])->save();

    $fresh = $application->fresh();

    expect($fresh->registrationSourceLabel())->toBe('Rekomendasi mahasiswa (data lama)')
        ->and($fresh->referrer_name)->toBe('Pendaftar Lama');

    $recorded = $service->recordReferrer($fresh, [
        'referrer_name' => 'Pendaftar Lama Diperbarui',
        'referral_category_id' => ReferralCategory::query()->where('name', 'Alumni')->value('id'),
    ], $admin);

    expect($recorded->referrer_name)->toBe('Pendaftar Lama Diperbarui')
        ->and($recorded->registration_source)->toBe('rekomendasi_mahasiswa');
});

test('referral and commission admin pages require the referrals permission', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);
    $this->get(route('admin.referrals.index'))->assertForbidden();

    $selection = makeUser('panitia_seleksi');
    $this->actingAs($selection);
    $this->get(route('admin.referrals.index'))->assertForbidden();

    $finance = makeUser('keuangan');
    $this->actingAs($finance);
    $this->get(route('admin.referrals.index'))->assertOk();
});

test('cash payment recorded by officer needs no proof upload and issues a unique receipt', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();

    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());
    $this->actingAs($admin);

    Livewire::test(AdminShow::class, ['application' => $application])
        ->set('cashPaidAt', now()->format('Y-m-d\TH:i'))
        ->set('cashNotes', 'Diterima di sekretariat PMB')
        ->call('recordCash')
        ->assertHasNoErrors();

    $payment = $application->fresh()->payment;

    expect($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->method?->is_cash)->toBeTrue()
        ->and($payment->receipt_number)->not->toBeNull()
        ->and($payment->proof_path)->toBeNull()
        ->and($payment->submissions()->where('status', PaymentStatus::Verified->value)->count())->toBe(1);

    // The same cash payment cannot be recorded twice.
    expect(fn () => app(PaymentService::class)->recordCash(
        $payment->fresh(), $admin, ['paid_at' => now()->toDateString()],
    ))->toThrow(RuntimeException::class, 'sudah lunas');

    // Receipt is downloadable by the owning applicant as a real PDF.
    $this->actingAs($camaba);
    $response = $this->get(route('camaba.pembayaran.receipt', $payment))->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/pdf');
    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

test('applicant can upload a wet-stamped cash receipt as supplementary proof version', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());

    $this->actingAs($admin);
    $payment = app(PaymentService::class)->recordCash(
        $application->fresh()->payment,
        $admin,
        ['paid_at' => now()->toDateString()],
    );
    $receipt = $payment->receipt_number;

    $this->actingAs($camaba);

    Livewire::test(CamabaPayment::class)
        ->assertSee('Unggah Bukti Kuitansi Tunai (Cap Basah)')
        ->set('cashReceiptProof', UploadedFile::fake()->create('kuitansi-cap-basah.pdf', 200, 'application/pdf'))
        ->call('uploadCashReceiptProof')
        ->assertHasNoErrors();

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->receipt_number)->toBe($receipt)
        ->and($payment->proof_path)->not->toBeNull()
        ->and($payment->activeSubmission?->version_number)->toBe(2)
        ->and($payment->activeSubmission?->hasProof())->toBeTrue()
        ->and($payment->submissions()->whereNotNull('proof_path')->count())->toBe(1)
        ->and(ActivityLog::query()->where('action', 'payment.cash_receipt_uploaded')->exists())->toBeTrue();

    $this->get(route('files.payment', $payment))->assertOk();
});

test('cash receipt proof upload rejects transfers and other applicant accounts', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());
    $method = PaymentMethod::transfer()->firstOrFail();

    $this->actingAs($camaba);
    Livewire::test(CamabaPayment::class)
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasNoErrors();

    $payment = $application->fresh()->payment;

    $this->actingAs($admin);
    app(PaymentService::class)->verify($payment->fresh(), $admin);

    $this->actingAs($camaba);
    Livewire::test(CamabaPayment::class)
        ->set('cashReceiptProof', UploadedFile::fake()->create('kuitansi.pdf', 100, 'application/pdf'))
        ->call('uploadCashReceiptProof')
        ->assertHasErrors('cashReceiptProof');

    $cashCamaba = makeCamaba();
    $cashApplication = app(ApplicationService::class)->startApplication($cashCamaba, refInternalStartData());
    $cashPayment = app(PaymentService::class)->recordCash(
        $cashApplication->fresh()->payment,
        $admin,
        ['paid_at' => now()->toDateString()],
    );

    expect(fn () => app(PaymentService::class)->attachCashReceiptProof(
        $cashPayment,
        $camaba,
        UploadedFile::fake()->create('kuitansi.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class, 'Hanya pendaftar pemilik');
});

test('cash amount manipulation and double payment are rejected by the service', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());
    $payment = $application->payment;

    expect(fn () => app(PaymentService::class)->recordCash(
        $payment, $admin, ['paid_at' => now()->toDateString(), 'amount' => 1],
    ))->toThrow(RuntimeException::class, 'tidak sesuai dengan tagihan');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Unpaid);
});

test('cancelling a cash payment is audited and cancels its unpaid commission', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();

    $application = $service->startApplication($camaba, refInternalStartData());
    $service->recordReferrer($application, [
        'referrer_name' => 'Sinta Mahasiswa',
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
    ], $admin);

    $this->actingAs($admin);
    $payment = app(PaymentService::class)->recordCash(
        $application->fresh()->payment,
        $admin,
        ['paid_at' => now()->toDateString()],
    );

    $commission = ReferralCommission::query()->firstOrFail();
    expect($commission->status)->toBe(ReferralCommissionStatus::PendingApproval);

    app(PaymentService::class)->cancelCashPayment($payment->fresh(), $admin, 'Salah input nominal di loket');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($commission->fresh()->status)->toBe(ReferralCommissionStatus::Cancelled)
        ->and(ActivityLog::query()->where('action', 'payment.cash_cancelled')->exists())->toBeTrue();
});

test('transfer still requires proof and only becomes paid after verification with receipt', function () {
    Storage::fake('local');
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, refInternalStartData());
    $this->actingAs($camaba);

    $method = PaymentMethod::transfer()->firstOrFail();

    Livewire::test(CamabaPayment::class)
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->call('uploadProof')
        ->assertHasErrors('proof');

    Livewire::test(CamabaPayment::class)
        ->set('payment_method_id', $method->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasNoErrors();

    $payment = $application->fresh()->payment;

    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($payment->receipt_number)->toBeNull();

    $this->actingAs($admin);
    app(PaymentService::class)->verify($payment->fresh(), $admin);

    $payment->refresh();

    expect($payment->status)->toBe(PaymentStatus::Verified)
        ->and($payment->receipt_number)->not->toBeNull();
});

test('dashboard separates transfer cash and per officer receipts', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);

    $cashApp = $service->startApplication(makeCamaba(), refInternalStartData());
    $this->actingAs($admin);
    app(PaymentService::class)->recordCash($cashApp->fresh()->payment, $admin, [
        'paid_at' => now()->toDateString(),
    ]);

    $this->actingAs($admin);
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Penerimaan per Metode (Rp)')
        ->assertSee('Tunai (cash)')
        ->assertSee('Tunai Hari Ini')
        ->assertSee('Per Sumber Pendaftaran')
        ->assertSee('Instagram');
});
