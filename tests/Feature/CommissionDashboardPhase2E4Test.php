<?php

use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutService;
use App\Services\CommissionReportService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2e4Application(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referral_category_name' => 'Mahasiswa Aktif',
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2e4Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2e4Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
{
    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 100000,
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ], $attributes));
    $commission->save();

    return $commission;
}

function phase2e4Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
{
    return CommissionPayoutAllocation::create(array_merge([
        'commission_id' => $commission->id,
        'current_payout_item_id' => null,
        'pending_reversal_item_id' => null,
        'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
        'is_anomalous' => false,
        'anomaly_note' => null,
    ], $attributes));
}

function phase2e4Eligible(User $approver, ?Referrer $referrer = null, array $commissionAttributes = [], array $snapshot = []): array
{
    $referrer ??= phase2e4Referrer();
    $application = phase2e4Application($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2e4Commission($application->fresh(), $approver, $commissionAttributes);
    $allocation = phase2e4Allocation($commission);

    return [$referrer, $application->fresh(), $commission, $allocation];
}

function phase2e4Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

function phase2e4DetachPeriod(Application $application): void
{
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    try {
        DB::table('applications')->where('id', $application->id)->update(['admission_period_id' => 999999]);
    } finally {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}

test('operational metrics only count the current admission period', function () {
    $approver = makeUser('keuangan');
    $current = AdmissionPeriod::current();
    expect($current)->not->toBeNull();

    phase2e4Eligible($approver, null, ['status' => 'pending_approval', 'approved_by' => null, 'approved_at' => null]);
    [, $otherApplication] = phase2e4Eligible($approver, null, ['status' => 'pending_approval', 'approved_by' => null, 'approved_at' => null]);
    phase2e4DetachPeriod($otherApplication);

    $metrics = app(CommissionReportService::class)->dashboardMetrics($approver, $current->id);

    expect($metrics['operational']['awaiting_approval']['count'])->toBe(1)
        ->and($metrics['period_id'])->toBe($current->id);
});

test('operational groups separate pending, eligible, reserved, and reversing correctly', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $current = AdmissionPeriod::current();
    $service = app(CommissionPayoutService::class);

    phase2e4Eligible($approver, null, ['status' => 'pending_approval', 'approved_by' => null, 'approved_at' => null]);
    phase2e4Eligible($approver, null, ['amount' => 20000]);
    phase2e4Eligible($approver, null, ['status' => 'ready_to_pay', 'amount' => 30000]);

    [$referrer, , $reserved] = phase2e4Eligible($approver, null, ['amount' => 40000]);
    $service->createDraft($referrer, [$reserved->id], $creator);

    // Reversing: a paid commission with a live reversal draft.
    [$referrer2, , $paidCommission] = phase2e4Eligible($approver);
    $payout = $service->createDraft($referrer2, [$paidCommission->id], $creator);
    $service->complete($payout, $finalizer, phase2e4Cash()->id);
    $service->createReversalDraft($payout, $creator, 'uji reversing.');

    // Anomalous allocation must not count as eligible.
    [, , $anomalous] = phase2e4Eligible($approver, null, ['amount' => 99000]);
    DB::table('commission_payout_allocations')->where('commission_id', $anomalous->id)
        ->update(['is_anomalous' => true]);

    $metrics = app(CommissionReportService::class)->dashboardMetrics($approver, $current->id);
    $ops = $metrics['operational'];

    expect($ops['awaiting_approval']['count'])->toBe(1)
        // approved + ready_to_pay by status: eligible two, reserved one,
        // and the anomalous approved one (excluded only from eligible).
        ->and($ops['approved_unpaid']['count'])->toBe(4)
        ->and($ops['eligible']['count'])->toBe(2)
        ->and($ops['eligible']['total'])->toBe('50000')
        ->and($ops['reserved']['count'])->toBe(1)
        ->and($ops['reversing']['count'])->toBe(1)
        ->and($metrics['stored_anomaly_count'])->toBe(1);
});

test('transaction metrics use paid_at across periods and keep legacy lanes separate', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);
    $current = AdmissionPeriod::current();

    // Current-period paid commission, fully reversed then repaid.
    [$referrer, , $main] = phase2e4Eligible($approver);
    $first = $service->createDraft($referrer, [$main->id], $creator);
    $service->complete($first, $finalizer, phase2e4Cash()->id, null, null, now()->toDateTimeString(), 'Pertama.');
    $reversal = $service->createReversalDraft($first, $creator, 'Salah rekening.');
    $service->completeReversal($reversal, $finalizer, phase2e4Cash()->id);
    $second = $service->createDraft($referrer, [$main->id], $creator);
    $service->complete($second, $finalizer, phase2e4Cash()->id, null, null, now()->toDateTimeString(), 'Ulang.');

    // Prior-period paid commission (detached cohort, paid_at now): must
    // still enter transaction metrics, but not operational metrics.
    [$referrer2, $priorApplication, $prior] = phase2e4Eligible($approver);
    $priorPayout = $service->createDraft($referrer2, [$prior->id], $creator);
    $service->complete($priorPayout, $finalizer, phase2e4Cash()->id, null, null, now()->toDateTimeString(), 'Lama.');
    phase2e4DetachPeriod($priorApplication);

    // Synthesized legacy (50k, referrer) and clean paid_legacy (75k, no referrer).
    $legacyApplication = phase2e4Application(['referrer_internal_id' => 'LEG-2E4']);
    $legacyApplication->forceFill(['referrer_id' => $referrer->id])->save();
    phase2e4Commission($legacyApplication->fresh(), $approver, [
        'amount' => 50000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);
    phase2e4Commission(phase2e4Application(['referrer_internal_id' => 'LEG-2E4-NULL']), $approver, [
        'referrer_id' => null,
        'amount' => 75000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);
    $service->catchUpLegacyAllocations();

    $metrics = app(CommissionReportService::class)->dashboardMetrics($approver, $current->id);

    // Gross normal: current-period first payment + repayment (200k) plus
    // the prior-period payment (100k), all by paid_at across cohorts.
    expect($metrics['ledger']['gross_normal'])->toBe('300000')
        ->and($metrics['ledger']['gross_legacy'])->toBe('50000')
        ->and($metrics['ledger']['reversal_signed'])->toBe('-100000')
        ->and($metrics['ledger']['net'])->toBe('250000')
        ->and($metrics['operational']['approved_unpaid']['count'])->toBe(0);
});

test('scoped officers only receive dashboard metrics within their visibility', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();
    $current = AdmissionPeriod::current();

    $referrer = phase2e4Referrer();
    $visibleApplication = phase2e4Application();
    $visibleApplication->forceFill(['referrer_id' => $referrer->id, 'admission_wave_id' => $wave->id])->save();
    $visible = phase2e4Commission($visibleApplication->fresh(), $approver);
    phase2e4Allocation($visible);

    $hiddenApplication = phase2e4Application(['referrer_internal_id' => '202101002']);
    $hiddenApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $hidden = phase2e4Commission($hiddenApplication->fresh(), $approver);
    phase2e4Allocation($hidden);

    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $metrics = app(CommissionReportService::class)->dashboardMetrics($scoped, $current->id);

    expect($metrics['operational']['eligible']['count'])->toBe(1)
        ->and($metrics['operational']['approved_unpaid']['count'])->toBe(1);
    expect($visible->id)->not->toBe($hidden->id);
});

test('opening the dashboard writes nothing and renders both metric groups', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');

    [$referrer, , $commission] = phase2e4Eligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $service->complete($payout, $finalizer, phase2e4Cash()->id);

    $before = [
        DB::table('commission_payout_allocations')->get()->toArray(),
        DB::table('commission_payouts')->get()->toArray(),
        DB::table('referral_commissions')->get()->toArray(),
    ];

    $this->actingAs($approver);
    Livewire::test(AdminDashboard::class)
        ->assertOk()
        ->assertSee('Operasional Komisi — Periode Berjalan')
        ->assertSee('Sepanjang waktu')
        ->assertSee('Net Ledger')
        ->assertSee('Rp 100.000');

    expect([
        DB::table('commission_payout_allocations')->get()->toArray(),
        DB::table('commission_payouts')->get()->toArray(),
        DB::table('referral_commissions')->get()->toArray(),
    ])->toEqual($before);
});
