<?php

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReferralCommissionStatus;
use App\Livewire\Admin\Master\PathManager;
use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
use App\Livewire\Admin\Referrals\Settings as ReferralSettings;
use App\Livewire\Camaba\Start;
use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use App\Services\CommissionService;
use App\Services\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function newFlowPath(string $code): AdmissionPath
{
    return AdmissionPath::query()->where('code', $code)->firstOrFail();
}

function newFlowProgram(string $code): StudyProgram
{
    return StudyProgram::query()->where('code', $code)->firstOrFail();
}

function newFlowCategory(string $name): ReferralCategory
{
    return ReferralCategory::query()->where('name', $name)->firstOrFail();
}

function newFlowStartData(array $overrides = []): array
{
    return array_merge([
        'admission_path_id' => newFlowPath('reguler')->id,
        'admission_wave_id' => null,
        'study_program_choice_1_id' => newFlowProgram('teknik-informatika')->id,
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'referrer_name' => null,
        'referral_category_id' => null,
        'referrer_identity' => null,
        'referrer_notes' => null,
    ], $overrides);
}

function newFlowUploadAndVerify(Application $application, $admin): void
{
    Storage::fake('local');
    $method = PaymentMethod::active()->firstOrFail();
    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    );

    auth()->login($admin);
    app(PaymentService::class)->verify($application->fresh()->payment, $admin);
}

test('self registration without referrer creates a draft and a reguler invoice', function () {
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);

    $application = $service->startApplication($camaba, newFlowStartData());

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->registration_source)->toBe('instagram')
        ->and($application->referrer_name)->toBeNull()
        ->and($application->referral_category_id)->toBeNull()
        ->and($application->payment)->not->toBeNull()
        ->and((float) $application->payment->amount)->toBe(200000.0)
        ->and($application->payment->status)->toBe(PaymentStatus::Unpaid)
        ->and(ReferralCommission::query()->count())->toBe(0);
});

test('applicant cannot set referrer at stage two but officers record mahasiswa satpam and PMB officer referrers', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);

    foreach ([
        ['Mahasiswa Aktif', 'Sinta Mahasiswa', 'NIM-001'],
        ['Tenaga Kependidikan / Pegawai', 'Bapak Satpam', 'SATPAM-01'],
        ['Petugas PMB', 'Bu Petugas', 'NIP-001'],
    ] as [$category, $name, $internalId]) {
        $camaba = makeCamaba();

        // Even if an applicant sends referrer fields, stage 2 ignores them.
        $application = $service->startApplication($camaba, newFlowStartData([
            'referrer_name' => $name,
            'referral_category_id' => newFlowCategory($category)->id,
        ]));

        expect($application->referrer_name)->toBeNull()
            ->and($application->referral_category_id)->toBeNull();

        $recorded = $service->recordReferrer($application, [
            'referrer_name' => $name,
            'referral_category_id' => newFlowCategory($category)->id,
            'referrer_identity' => '081200000000',
            'referrer_internal_id' => $internalId,
            'referrer_notes' => 'Dibantu langsung di kampus',
            'referrer_verified' => true,
        ], $admin);

        expect($recorded->referrer_name)->toBe($name)
            ->and($recorded->referral_category_name)->toBe($category)
            ->and($recorded->referrer_identity)->toBe('081200000000')
            ->and($recorded->referrer_internal_id)->toBe($internalId)
            ->and($recorded->referrer_recorded_by)->toBe($admin->id)
            ->and($recorded->referrer_verified_at)->not->toBeNull();
    }
});

test('ekstensi path creates a 300000 invoice and rejects unavailable programs', function () {
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();

    $application = $service->startApplication($camaba, newFlowStartData([
        'admission_path_id' => newFlowPath('ekstensi')->id,
    ]));

    expect((float) $application->payment->amount)->toBe(300000.0);

    $other = makeCamaba();
    expect(fn () => $service->startApplication($other, newFlowStartData([
        'admission_path_id' => newFlowPath('ekstensi')->id,
        'study_program_choice_1_id' => newFlowProgram('teknik-lingkungan')->id,
    ])))->toThrow(RuntimeException::class, 'tidak tersedia pada jalur');

    expect(Application::query()->where('user_id', $other->id)->count())->toBe(0);
});

test('commission is generated only after payment verification and never twice', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();

    $application = $service->startApplication($camaba, newFlowStartData());
    $service->recordReferrer($application, [
        'referrer_name' => 'Sinta Mahasiswa',
        'referral_category_id' => newFlowCategory('Mahasiswa Aktif')->id,
    ], $admin);

    Storage::fake('local');
    $method = PaymentMethod::active()->firstOrFail();
    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    );

    expect(ReferralCommission::query()->count())->toBe(0);

    $this->actingAs($admin);
    app(PaymentService::class)->verify($application->fresh()->payment, $admin);

    $commission = ReferralCommission::query()->firstOrFail();

    expect($commission->amount)->toBe(100000)
        ->and($commission->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($commission->referrer_name)->toBe('Sinta Mahasiswa');

    $again = app(CommissionService::class)->generateForApplication($application->fresh());

    expect($again->id)->toBe($commission->id)
        ->and(ReferralCommission::query()->count())->toBe(1);

    $service2 = app(CommissionService::class);
    $service2->approve($commission, $admin);
    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved)
        ->and($commission->fresh()->approved_by)->toBe($admin->id);

    $service2->markReadyToPay($commission->fresh(), $admin);
    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::ReadyToPay);

    expect(fn () => $service2->cancel($commission->fresh(), $admin, ''))->toThrow(RuntimeException::class);

    // Phase 2B: manual per-commission payment is retired; a commission may
    // only become paid by completing a payout batch through the ledger.
    expect(fn () => $service2->markPaid($commission->fresh(), $admin, 'Transfer tunai'))
        ->toThrow(RuntimeException::class, 'batch payout');
    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::ReadyToPay);
});

test('self registration and PMB officer referrals earn no commission', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);

    $mandiri = $service->startApplication(makeCamaba(), newFlowStartData());
    newFlowUploadAndVerify($mandiri, $admin);

    $officer = $service->startApplication(makeCamaba(), newFlowStartData());
    $service->recordReferrer($officer, [
        'referrer_name' => 'Bu Petugas',
        'referral_category_id' => newFlowCategory('Petugas PMB')->id,
    ], $admin);
    newFlowUploadAndVerify($officer, $admin);

    expect(ReferralCommission::query()->count())->toBe(0);
});

test('path change updates the invoice before proof but is locked afterwards', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();

    $application = $service->startApplication($camaba, newFlowStartData());
    $invoiceNumber = $application->payment->invoice_number;

    $application = $service->startApplication($camaba, newFlowStartData([
        'admission_path_id' => newFlowPath('ekstensi')->id,
    ]));

    expect((float) $application->payment->amount)->toBe(300000.0)
        ->and($application->payment->invoice_number)->toBe($invoiceNumber);

    Storage::fake('local');
    $method = PaymentMethod::active()->firstOrFail();
    app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $method->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    );

    expect(fn () => $service->startApplication($camaba, newFlowStartData()))->toThrow(RuntimeException::class, 'tidak dapat diubah');

    $this->actingAs($admin);
    app(PaymentService::class)->verify($application->fresh()->payment, $admin);

    expect(fn () => $service->startApplication($camaba, newFlowStartData()))->toThrow(RuntimeException::class, 'tidak dapat diubah')
        ->and((float) $application->fresh()->payment->amount)->toBe(300000.0);
});

test('submission is blocked while payment is pending and optional documents do not block', function () {
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();

    $application = $service->startApplication($camaba, newFlowStartData());
    completeApplicantData($application);
    attachRequiredDocuments($application);

    // Complete the profile but leave the payment unverified (pending proof).
    $application->fresh()->payment->forceFill([
        'status' => PaymentStatus::Pending,
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
    ])->save();

    $blockers = implode("\n", $application->fresh()->submissionBlockers());

    expect($blockers)->toContain('Pembayaran pendaftaran belum terverifikasi.')
        ->and($application->fresh()->isReadyForSubmission())->toBeFalse();

    expect(fn () => $service->submit($application->fresh()))->toThrow(RuntimeException::class);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft)
        ->and($application->fresh()->registration_number)->toBeNull();

    // Optional documents were never uploaded, yet with a verified payment
    // the application becomes ready.
    $application->fresh()->payment->forceFill(['status' => PaymentStatus::Verified])->save();

    expect($application->fresh()->submissionBlockers())->toBe([])
        ->and($application->fresh()->isReadyForSubmission())->toBeTrue();
});

test('stage two component confirms choices and creates the ekstensi invoice', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    Livewire::test(Start::class)
        ->assertDontSee('Nama Pemberi Referensi')
        ->set('admission_path_id', newFlowPath('ekstensi')->id)
        ->set('study_program_choice_1_id', newFlowProgram('teknik-informatika')->id)
        ->set('registration_source', 'instagram')
        ->call('confirm')
        ->assertHasNoErrors();

    $application = Application::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($application->admission_path_id)->toBe(newFlowPath('ekstensi')->id)
        ->and((float) $application->payment->amount)->toBe(300000.0)
        ->and($application->registration_source)->toBe('instagram')
        ->and($application->referrer_name)->toBeNull();
});

test('admin can configure program availability per path and commission rules', function () {
    $admin = makeUser('admin');
    $this->actingAs($admin);
    $service = app(ApplicationService::class);

    $program = newFlowProgram('teknik-lingkungan');
    $reguler = newFlowPath('reguler');

    Livewire::test(PathManager::class)
        ->call('toggleProgram', $reguler->id, $program->id);

    expect($service->programsAvailableFor(
        $service->openPeriod()->id,
        $reguler->id,
    )->contains('id', $program->id))->toBeFalse();

    Livewire::test(PathManager::class)
        ->call('toggleProgram', $reguler->id, $program->id);

    expect($service->programsAvailableFor(
        $service->openPeriod()->id,
        $reguler->id,
    )->contains('id', $program->id))->toBeTrue();

    // Custom category + rule drive the generated commission amount.
    $category = ReferralCategory::query()->where('name', 'Alumni')->firstOrFail();
    $camaba = makeCamaba();
    $application = $service->startApplication($camaba, newFlowStartData());
    $service->recordReferrer($application, [
        'referrer_name' => 'Alumni Peduli',
        'referral_category_id' => $category->id,
    ], $admin);

    Livewire::test(ReferralSettings::class)
        ->set('rulePathId', newFlowPath('reguler')->id)
        ->set('ruleCategoryId', $category->id)
        ->set('ruleAmount', '75000')
        ->call('saveRule')
        ->assertHasNoErrors();

    newFlowUploadAndVerify($application, $admin);

    $commission = ReferralCommission::query()->firstOrFail();
    expect($commission->amount)->toBe(75000);

    Livewire::test(ReferralsIndex::class)
        ->assertSee('Alumni Peduli')
        ->assertSee('75.000')
        ->call('approve', $commission->id)
        ->assertHasNoErrors();

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved);
});
