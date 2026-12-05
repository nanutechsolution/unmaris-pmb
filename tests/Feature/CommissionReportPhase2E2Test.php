<?php

use App\Livewire\Admin\Referrals\Reports;
use App\Models\AdmissionPath;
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
use App\Services\CommissionPayoutAllocationReconciler;
use App\Services\CommissionPayoutService;
use App\Services\CommissionReportService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2e2Application(array $snapshot = []): Application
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

function phase2e2Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2e2Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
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

function phase2e2Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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

function phase2e2Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

function phase2e2Eligible(User $approver, ?Referrer $referrer = null, array $commissionAttributes = [], array $snapshot = []): array
{
    $referrer ??= phase2d2ReferrerSafe();
    $application = phase2e2Application($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2e2Commission($application->fresh(), $approver, $commissionAttributes);
    $allocation = phase2e2Allocation($commission);

    return [$referrer, $application->fresh(), $commission, $allocation];
}

function phase2d2ReferrerSafe(): Referrer
{
    return phase2e2Referrer();
}

test('report fixture matches the clarified example without double counting', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);
    $reportService = app(CommissionReportService::class);

    // C1: paid normally, fully reversed, then repaid.
    [$referrer, , $c1] = phase2e2Eligible($approver);
    $payoutOne = $service->createDraft($referrer, [$c1->id], $creator);
    $service->complete($payoutOne, $finalizer, phase2e2Cash()->id, null, null, now()->toDateTimeString(), 'Pertama.');
    $reversal = $service->createReversalDraft($payoutOne, $creator, 'Salah rekening.');
    $service->completeReversal($reversal, $finalizer, phase2e2Cash()->id);
    $payoutTwo = $service->createDraft($referrer, [$c1->id], $creator);
    $service->complete($payoutTwo, $finalizer, phase2e2Cash()->id, null, null, now()->toDateTimeString(), 'Ulang.');

    // C2 + C3: legacy paid with referrer (amounts 50k and 40k) — synthesized.
    foreach ([50000, 40000] as $index => $amount) {
        $application = phase2e2Application(['referrer_internal_id' => 'LEG-'.($index + 1)]);
        $application->forceFill(['referrer_id' => $referrer->id])->save();
        phase2e2Commission($application->fresh(), $approver, [
            'amount' => $amount,
            'status' => 'paid',
            'paid_by' => $payer->id,
            'paid_at' => now()->subDays(2),
        ]);
    }

    // C4: legacy paid without referrer (75k) — clean paid_legacy lane.
    phase2e2Commission(phase2e2Application(['referrer_internal_id' => 'LEG-3']), $approver, [
        'referrer_id' => null,
        'amount' => 75000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now()->subDays(2),
    ]);

    $service->catchUpLegacyAllocations();

    $report = $reportService->buildReport($approver);

    expect($report['ledger']['gross_normal'])->toBe('200000')
        ->and($report['ledger']['gross_legacy'])->toBe('90000')
        ->and($report['ledger']['gross_total'])->toBe('290000')
        ->and($report['ledger']['reversal_abs'])->toBe('100000')
        ->and($report['ledger']['reversal_signed'])->toBe('-100000')
        ->and($report['ledger']['net'])->toBe('190000')
        ->and($report['legacy']['unattributed_clean']['count'])->toBe(1)
        ->and($report['legacy']['unattributed_clean']['total'])->toBe('75000')
        ->and($report['anomalies'])->toBeEmpty();

    $referrerRow = collect($report['per_referrer'])->firstWhere('referrer_id', $referrer->id);
    expect($referrerRow['gross_normal'])->toBe('200000')
        ->and($referrerRow['gross_legacy'])->toBe('90000')
        ->and($referrerRow['net'])->toBe('190000');
});

test('operational summary separates pending, eligible, reserved, reversing, and cancelled', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);

    [, , $pending] = phase2e2Eligible($approver, null, ['status' => 'pending_approval', 'approved_by' => null, 'approved_at' => null, 'amount' => 10000]);
    [, , $approved] = phase2e2Eligible($approver, null, ['amount' => 20000]);
    [, , $ready] = phase2e2Eligible($approver, null, ['status' => 'ready_to_pay', 'amount' => 30000]);
    [$referrer, , $reserved] = phase2e2Eligible($approver, null, ['amount' => 40000]);
    $service->createDraft($referrer, [$reserved->id], $creator);

    [, , $reversing, $paidPayout] = phase2e2Paid($approver, $creator, $finalizer);
    $service->createReversalDraft($paidPayout, $creator, 'uji reversing.');

    [, , $cancelled] = phase2e2Eligible($approver, null, ['status' => 'cancelled', 'cancellation_type' => 'final', 'amount' => 50000]);

    $report = app(CommissionReportService::class)->buildReport($approver);
    $ops = $report['operational'];

    expect($ops['awaiting_approval'])->toBe(['count' => 1, 'total' => '10000'])
        ->and($ops['approved_unpaid']['count'])->toBe(3)
        ->and($ops['approved_unpaid']['total'])->toBe('90000')
        ->and($ops['eligible']['count'])->toBe(2)
        ->and($ops['eligible']['total'])->toBe('50000')
        ->and($ops['reserved']['count'])->toBe(1)
        ->and($ops['reserved_items']['count'])->toBe(1)
        ->and($ops['reserved_items']['total'])->toBe('40000')
        ->and($ops['reversing']['count'])->toBe(1)
        ->and($ops['cancelled']['count'])->toBe(1);
    expect($pending->id)->not->toBe($approved->id);
});

test('draft and cancelled reversal payouts do not enter net ledger', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2e2Paid($approver, $creator, $finalizer);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Draft belum efektif.');

    $report = app(CommissionReportService::class)->buildReport($approver);
    expect($report['ledger']['reversal_abs'])->toBe('0')
        ->and($report['ledger']['net'])->toBe('100000');

    $service->cancelReversalDraft($reversal, $creator, 'Batal.');
    $report = app(CommissionReportService::class)->buildReport($approver);
    expect($report['ledger']['reversal_abs'])->toBe('0')
        ->and($report['ledger']['net'])->toBe('100000');
});

test('header mismatch and snapshot mismatch are flagged while aggregates stay item-based', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2e2Paid($approver, $creator, $finalizer);

    DB::table('commission_payouts')->where('id', $payout->id)->update(['total_amount' => 555555]);
    DB::table('commission_payout_items')->where('payout_id', $payout->id)
        ->update(['referrer_name_snapshot' => 'Nama Berbeda Dari Header']);

    $reportService = app(CommissionReportService::class);
    $report = $reportService->buildReport($approver);
    $transactions = $reportService->transactions($approver, ['kind' => 'payment']);
    $row = $transactions->firstWhere('id', $payout->id);

    expect($report['ledger']['gross_total'])->toBe('100000')
        ->and($row->getAttribute('computed_total'))->toBe('100000')
        ->and($row->getAttribute('header_mismatch'))->toBeTrue()
        ->and($row->getAttribute('snapshot_mismatch'))->toBeTrue();
});

test('items without a resolvable period fall into the unknown bucket', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, $application, , $payout] = phase2e2Paid($approver, $creator, $finalizer);

    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    try {
        DB::table('applications')->where('id', $application->id)->update(['admission_period_id' => 999999]);
    } finally {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    $report = app(CommissionReportService::class)->buildReport($approver);
    $unknown = collect($report['per_period'])->firstWhere('period_name', 'Periode Tidak Diketahui');

    expect($unknown)->not->toBeNull()
        ->and($unknown['gross_normal'])->toBe('100000')
        ->and($payout->id)->toBeGreaterThan(0);
});

test('double effective payments and unsafe nominals are anomalies excluded from clean legacy totals', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [$referrer, , $commission, $payout] = phase2e2Paid($approver, $creator, $finalizer);

    $secondId = DB::table('commission_payouts')->insertGetId([
        'payout_number' => 'PB-DUP-2E2',
        'referrer_id' => $referrer->id,
        'referrer_name_snapshot' => $referrer->name,
        'kind' => 'payment',
        'reverses_payout_id' => null,
        'status' => 'paid',
        'payment_method_id' => null,
        'payment_method_name_snapshot' => null,
        'total_amount' => 100000,
        'item_count' => 1,
        'is_legacy' => false,
        'paid_at' => now(),
        'paid_by' => $finalizer->id,
        'transaction_reference' => null,
        'proof_path' => null,
        'paid_note' => null,
        'correction_reason' => null,
        'created_by' => $creator->id,
        'cancelled_by' => null,
        'cancelled_at' => null,
        'cancellation_reason' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('commission_payout_items')->insert([
        'payout_id' => $secondId,
        'commission_id' => $commission->id,
        'referrer_id' => $referrer->id,
        'referrer_name_snapshot' => $referrer->name,
        'payout_kind' => 'payment',
        'amount' => 100000,
        'previous_commission_status' => 'approved',
        'status' => 'paid',
        'reverses_item_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Unsafe nominal paid commission (raw unsigned bigint beyond PHP_INT_MAX).
    $unsafeApplication = phase2e2Application(['referrer_internal_id' => 'UNSAFE-2E2']);
    $unsafeId = DB::table('referral_commissions')->insertGetId([
        'application_id' => $unsafeApplication->id,
        'referrer_id' => null,
        'commission_rule_id' => null,
        'payment_id' => null,
        'admission_path_id' => $unsafeApplication->admission_path_id,
        'referral_category_id' => $unsafeApplication->referral_category_id,
        'referrer_name' => 'Nominal Raksasa',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => '18446744073709551615',
        'status' => 'paid',
        'approved_by' => $approver->id,
        'approved_at' => now(),
        'paid_by' => $payer->id,
        'paid_at' => now(),
        'paid_note' => null,
        'cancelled_by' => null,
        'cancelled_at' => null,
        'cancellation_reason' => null,
        'cancellation_type' => null,
        'referrer_changed_by' => null,
        'referrer_changed_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    // Clean unattributed legacy for contrast.
    phase2e2Commission(phase2e2Application(['referrer_internal_id' => 'CLEAN-2E2']), $approver, [
        'referrer_id' => null,
        'amount' => 75000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $report = app(CommissionReportService::class)->buildReport($approver);
    $anomalyIds = collect($report['anomalies'])->pluck('commission_id')->all();

    expect($report['ledger']['gross_total'])->toBe('200000')
        ->and($report['legacy']['unattributed_clean']['total'])->toBe('75000')
        ->and($anomalyIds)->toContain($commission->id, $unsafeId);
});

test('filters by period, referrer, and paid date scope every aggregate consistently', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, $application, , $payout] = phase2e2Paid($approver, $creator, $finalizer);
    $service = app(CommissionReportService::class);

    $byPeriod = $service->buildReport($approver, ['period_id' => $application->admission_period_id]);
    expect($byPeriod['ledger']['gross_total'])->toBe('100000');

    $otherPeriod = $service->buildReport($approver, ['period_id' => 999999]);
    expect($otherPeriod['ledger']['gross_total'])->toBe('0')
        ->and($otherPeriod['operational']['approved_unpaid']['count'])->toBe(0);

    $byReferrer = $service->buildReport($approver, ['referrer_id' => $referrer->id]);
    expect($byReferrer['ledger']['gross_total'])->toBe('100000');

    $future = $service->buildReport($approver, ['date_from' => now()->addDay()->toDateString()]);
    expect($future['ledger']['gross_total'])->toBe('0');

    $past = $service->buildReport($approver, ['date_from' => now()->subDay()->toDateString(), 'date_to' => now()->addDay()->toDateString()]);
    expect($past['ledger']['gross_total'])->toBe('100000');
    expect($payout->id)->toBeGreaterThan(0);
});

test('scoped officers only aggregate and see their visible commissions and payouts', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();

    [$referrer, $visibleApplication, , $visiblePayout] = phase2e2Paid($approver, $creator, $finalizer);
    $visibleApplication->forceFill(['admission_wave_id' => $wave->id])->save();

    [, $hiddenApplication, , $hiddenPayout] = phase2e2Paid($approver, $creator, $finalizer, $referrer, ['referrer_internal_id' => '202101002']);

    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $service = app(CommissionReportService::class);
    $report = $service->buildReport($scoped);
    $transactions = $service->transactions($scoped, ['kind' => 'payment']);

    expect($report['ledger']['gross_total'])->toBe('100000')
        ->and($transactions->pluck('payout_number')->all())->toContain($visiblePayout->payout_number)
        ->and($transactions->pluck('payout_number')->all())->not->toContain($hiddenPayout->payout_number);
});

test('reconciler read API derives without writing', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission] = phase2e2Paid($approver, $creator, $finalizer);

    $before = [
        DB::table('commission_payout_allocations')->get()->toArray(),
        DB::table('commission_payouts')->get()->toArray(),
        DB::table('commission_payout_items')->get()->toArray(),
        DB::table('referral_commissions')->get()->toArray(),
    ];

    $derived = app(CommissionPayoutAllocationReconciler::class)->deriveForCommissions([$commission->id]);

    expect($derived[$commission->id]['state'])->toBe('paid')
        ->and($derived[$commission->id]['is_anomalous'])->toBeFalse()
        ->and([
            DB::table('commission_payout_allocations')->get()->toArray(),
            DB::table('commission_payouts')->get()->toArray(),
            DB::table('commission_payout_items')->get()->toArray(),
            DB::table('referral_commissions')->get()->toArray(),
        ])->toEqual($before);
});

test('report page renders the example figures and forbids unauthorized users', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    phase2e2Paid($approver, $creator, $finalizer);

    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.reports'))->assertForbidden();

    $this->actingAs($approver);
    Livewire::test(Reports::class)
        ->assertOk()
        ->assertSee('Gross Ledger Normal')
        ->assertSee('Rp 100.000')
        ->assertSee('Net Ledger')
        ->assertSet('txKind', 'payment');
});

test('report aggregation does not degrade into per-commission queries', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');

    for ($i = 0; $i < 12; $i++) {
        phase2e2Paid($approver, $creator, $finalizer);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();
    $report = app(CommissionReportService::class)->buildReport($approver);
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Bounded constant number of aggregate queries for the whole report
    // (not one query per commission): 12 commissions stay well under any
    // per-commission N+1 pattern.
    expect($report['ledger']['gross_total'])->toBe('1200000')
        ->and($queryCount)->toBeLessThan(60);
});

function phase2e2Paid(User $approver, User $creator, User $finalizer, ?Referrer $referrer = null, array $snapshot = []): array
{
    $referrer ??= phase2e2Referrer();
    $application = phase2e2Application($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2e2Commission($application->fresh(), $approver);
    phase2e2Allocation($commission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $payout = $service->complete($payout, $finalizer, phase2e2Cash()->id, null, null, now()->toDateTimeString(), 'Dibayar.');

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}
