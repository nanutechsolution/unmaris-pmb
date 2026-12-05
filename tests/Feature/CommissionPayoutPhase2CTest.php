<?php

use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\CommissionPayout;
use App\Models\CommissionPayoutAllocation;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutAllocationReconciler;
use App\Services\CommissionPayoutService;
use App\Services\CommissionService;
use App\Services\Concerns\RetriesTransactionsOnDeadlock;
use App\Services\LegacyCommissionPayoutSynthesizer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2cCategory(string $name): ReferralCategory
{
    return ReferralCategory::query()->where('name', $name)->firstOrFail();
}

function phase2cApplication(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $category = phase2cCategory('Mahasiswa Aktif');
    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2cReferrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => phase2cCategory('Mahasiswa Aktif')->id,
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2cCommission(Application $application, User $approver, array $attributes = []): ReferralCommission
{
    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => phase2cCategory('Mahasiswa Aktif')->id,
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

function phase2cAllocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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

/**
 * One fully paid payout for one commission, completed by the finalizer.
 *
 * @return array{0: Referrer, 1: Application, 2: ReferralCommission, 3: CommissionPayout}
 */
function phase2cPaidPayout(User $approver, User $creator, User $finalizer, array $commissionAttributes = [], array $snapshot = []): array
{
    $referrer = phase2cReferrer();
    $application = phase2cApplication($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2cCommission($application->fresh(), $approver, $commissionAttributes);
    phase2cAllocation($commission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $payout = $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Dibayar.');

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}

function phase2cCashMethod(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

// ---------------------------------------------------------------------------
// A1 — shared synthesis implementation
// ---------------------------------------------------------------------------

test('migration shim and runtime catch-up share the same synthesis service', function () {
    $approver = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $referrer = phase2cReferrer();
    $application = phase2cApplication();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2cCommission($application->fresh(), $approver, [
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_12_17_110000_create_commission_payout_ledger.php');
    $viaMigration = $migration->synthesizeLegacyPayouts();

    expect($viaMigration['payouts_synthesized'])->toBe(1)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->exists())->toBeTrue();

    $viaService = app(CommissionPayoutService::class)->catchUpLegacyAllocations();
    expect($viaService['payouts_synthesized'])->toBe(0)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->count())->toBe(1);

    expect(app(LegacyCommissionPayoutSynthesizer::class)->run()['payouts_synthesized'])->toBe(0);
});

// ---------------------------------------------------------------------------
// A2 — orphan proof cleanup
// ---------------------------------------------------------------------------

test('orphan proof cleanup honors dry-run, grace period, and referenced files', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2cPaidPayout($approver, $creator, $finalizer);

    // A referenced proof (attached to the just-paid payout).
    Storage::disk('local')->put('pmb/commission-payouts/1/referenced.pdf', 'ref');
    DB::table('commission_payouts')->where('id', $payout->id)
        ->update(['proof_path' => 'pmb/commission-payouts/1/referenced.pdf']);
    touch(Storage::disk('local')->path('pmb/commission-payouts/1/referenced.pdf'), now()->subDays(3)->timestamp);

    // An old orphan and a recent orphan under the same directory.
    Storage::disk('local')->put('pmb/commission-payouts/1/orphan-old.pdf', 'old');
    touch(Storage::disk('local')->path('pmb/commission-payouts/1/orphan-old.pdf'), now()->subDays(3)->timestamp);
    Storage::disk('local')->put('pmb/commission-payouts/1/orphan-recent.pdf', 'recent');

    $service = app(CommissionPayoutService::class);

    $dry = $service->cleanupOrphanedProofs(true, 24);
    expect($dry['orphaned'])->toBe(1)
        ->and($dry['deleted'])->toBe(0)
        ->and($dry['files'])->toContain('pmb/commission-payouts/1/orphan-old.pdf')
        ->and(Storage::disk('local')->exists('pmb/commission-payouts/1/orphan-old.pdf'))->toBeTrue();

    $executed = $service->cleanupOrphanedProofs(false, 24);
    expect($executed['deleted'])->toBe(1)
        ->and(Storage::disk('local')->exists('pmb/commission-payouts/1/orphan-old.pdf'))->toBeFalse()
        ->and(Storage::disk('local')->exists('pmb/commission-payouts/1/referenced.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('pmb/commission-payouts/1/orphan-recent.pdf'))->toBeTrue();
});

// ---------------------------------------------------------------------------
// A3 — deadlock retry trait
// ---------------------------------------------------------------------------

test('deadlock retry retries only transient failures up to three attempts', function () {
    $probe = new class
    {
        use RetriesTransactionsOnDeadlock;

        public function run(callable $operation): mixed
        {
            return $this->runRetryingTransactions($operation);
        }
    };

    $counter = new class
    {
        public int $n = 0;
    };

    $result = $probe->run(function () use ($counter) {
        $counter->n++;
        if ($counter->n < 3) {
            throw new QueryException('mysql', 'update t', [], new Exception('Deadlock found when trying to get lock'));
        }

        return 'ok';
    });
    expect($result)->toBe('ok')->and($counter->n)->toBe(3);

    $counter->n = 0;
    expect(fn () => $probe->run(function () use ($counter) {
        $counter->n++;
        throw new RuntimeException('validasi bisnis');
    }))->toThrow(RuntimeException::class, 'validasi bisnis');
    expect($counter->n)->toBe(1);

    $counter->n = 0;
    expect(fn () => $probe->run(function () use ($counter) {
        $counter->n++;
        throw new QueryException('mysql', 'update t', [], new Exception('Deadlock found when trying to get lock'));
    }))->toThrow(QueryException::class);
    expect($counter->n)->toBe(3);
});

// ---------------------------------------------------------------------------
// A4 — mass-assignment hardening
// ---------------------------------------------------------------------------

test('commission payment fields cannot be mass-assigned', function () {
    $application = phase2cApplication();
    $commission = ReferralCommission::create([
        'application_id' => $application->id,
        'referrer_name' => 'Uji Mass Assignment',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 100000,
        'status' => 'paid',
        'paid_by' => makeUser('keuangan')->id,
        'paid_at' => now(),
        'paid_note' => 'coba bypass',
    ]);

    expect($commission->fresh()->status->value)->toBe('pending_approval')
        ->and($commission->fresh()->paid_by)->toBeNull()
        ->and($commission->fresh()->paid_at)->toBeNull()
        ->and($commission->fresh()->paid_note)->toBeNull();
});

// ---------------------------------------------------------------------------
// B — reversal
// ---------------------------------------------------------------------------

test('valid reversal completion restores the commission and leaves the original payout untouched', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);
    $originalBefore = $payout->only(['status', 'total_amount', 'referrer_name_snapshot', 'paid_by', 'proof_path']);
    $itemBefore = $payout->items->first()->only(['status', 'amount', 'referrer_name_snapshot']);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Nominal dibayar ke rekening lama yang salah.');

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($reversal->kind)->toBe('reversal')
        ->and($reversal->status)->toBe('draft')
        ->and($reversal->reverses_payout_id)->toBe($payout->id)
        ->and((int) $reversal->total_amount)->toBe(-(int) $payout->total_amount)
        ->and($allocation->state)->toBe('reversing')
        ->and($commission->fresh()->status->value)->toBe('paid');

    $completed = $service->completeReversal($reversal, $finalizer, phase2cCashMethod()->id, null, null, now()->toDateTimeString(), 'Dana dikembalikan.');

    expect($completed->status)->toBe('paid')
        ->and($completed->items->first()->status)->toBe('paid')
        ->and($payout->fresh()->only(array_keys($originalBefore)))->toBe($originalBefore)
        ->and($payout->items->first()->fresh()->only(array_keys($itemBefore)))->toBe($itemBefore)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned')
        ->and($commission->fresh()->status->value)->toBe('approved')
        ->and($commission->histories()->where('event_type', 'reversal_completed')->exists())->toBeTrue();
});

test('reversal is rejected for draft, cancelled, and reversal payouts and for a second live reversal', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);

    [$referrer, , $commission] = phase2cEligibleSnippet($approver);
    $draft = $service->createDraft($referrer, [$commission->id], $creator);
    expect(fn () => $service->createReversalDraft($draft, $creator, 'terlalu dini'))
        ->toThrow(RuntimeException::class, 'sudah dibayar');

    $service->cancelDraft($draft, $creator, 'batalkan draft');
    expect(fn () => $service->createReversalDraft($draft->fresh(), $creator, 'terlalu dini'))
        ->toThrow(RuntimeException::class, 'sudah dibayar');

    [, , , $paidPayout] = phase2cPaidPayout($approver, $creator, $finalizer);
    $reversal = $service->createReversalDraft($paidPayout, $creator, 'koreksi');

    expect(fn () => $service->createReversalDraft($paidPayout, $creator, 'kedua'))
        ->toThrow(RuntimeException::class, 'reversal');
    expect(fn () => $service->createReversalDraft($reversal, $creator, 'reversal dari reversal'))
        ->toThrow(RuntimeException::class, 'pembayaran');
});

test('cancelling a reversal draft frees the slot for a new reversal', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);

    $first = $service->createReversalDraft($payout, $creator, 'Percobaan pertama.');
    $cancelled = $service->cancelReversalDraft($first, $creator, 'Dokumen pendukung keliru.');

    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->items->first()->status)->toBe('released')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('paid');

    $second = $service->createReversalDraft($payout, $creator, 'Percobaan kedua yang benar.');
    $completed = $service->completeReversal($second, $finalizer, phase2cCashMethod()->id);
    expect($completed->status)->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('approved');
});

test('reversal completion enforces maker-checker against the original approver', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2cPaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    expect(fn () => $service->completeReversal($reversal, $approver, phase2cCashMethod()->id))
        ->toThrow(RuntimeException::class, 'penyetuju');

    expect($service->completeReversal($reversal, $finalizer, phase2cCashMethod()->id)->status)->toBe('paid');
});

test('tampered reversal items are rejected at completion with full rollback', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    DB::table('commission_payout_items')->where('id', $reversal->items->first()->id)
        ->update(['amount' => 999999]);

    expect(fn () => $service->completeReversal($reversal, $finalizer, phase2cCashMethod()->id))
        ->toThrow(RuntimeException::class);

    expect($reversal->fresh()->status)->toBe('draft')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reversing')
        ->and($commission->fresh()->status->value)->toBe('paid');
});

test('legacy items with unknown previous status restore to pending approval requiring fresh approval', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');

    $referrer = phase2cReferrer();
    $application = phase2cApplication();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2cCommission($application->fresh(), $approver, [
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();
    $legacyPayout = CommissionPayout::query()->where('payout_number', 'PB-LEGACY-'.$commission->id)->firstOrFail();
    expect($legacyPayout->items->first()->previous_commission_status)->toBeNull();

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($legacyPayout, $creator, 'Pembayaran legacy salah penerima.');
    $service->completeReversal($reversal, $finalizer, phase2cCashMethod()->id);

    $commission->refresh();
    expect($commission->status->value)->toBe('pending_approval')
        ->and($commission->approved_by)->toBeNull()
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned');

    // Fresh approval and repayment through a brand-new batch.
    app(CommissionService::class)->approve($commission, $finalizer);
    $newPayout = $service->createDraft($referrer, [$commission->id], $creator);
    $service->complete($newPayout, $creator, phase2cCashMethod()->id, null, null, now()->toDateTimeString(), 'Dibayar ulang.');

    expect($commission->fresh()->status->value)->toBe('paid')
        ->and(CommissionPayout::query()->where('kind', 'payment')->where('is_legacy', false)->count())->toBe(1);
});

// ---------------------------------------------------------------------------
// C — reconciliation
// ---------------------------------------------------------------------------

test('reconciliation derives the full P1 R1-cancelled R2 P2 chain and repairs only the projection', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission, $payoutOne] = phase2cPaidPayout($approver, $creator, $finalizer);

    $service = app(CommissionPayoutService::class);
    $reconciler = app(CommissionPayoutAllocationReconciler::class);

    $reversalOne = $service->createReversalDraft($payoutOne, $creator, 'Percobaan pertama.');
    $service->cancelReversalDraft($reversalOne, $creator, 'Dibatalkan.');
    $reversalTwo = $service->createReversalDraft($payoutOne, $creator, 'Percobaan kedua.');
    $service->completeReversal($reversalTwo, $finalizer, phase2cCashMethod()->id);

    $payoutTwo = $service->createDraft($referrer, [$commission->id], $creator);
    $service->complete($payoutTwo, $finalizer, phase2cCashMethod()->id);
    $payoutTwoItemId = $payoutTwo->items->first()->id;

    $read = $reconciler->reconcile(false);
    expect($read['anomalous'])->toBe(0)
        ->and($read['details'])->toBeEmpty();

    // Corrupt the projection; read-only must not touch the database.
    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)
        ->update(['state' => 'unassigned', 'current_payout_item_id' => null]);

    $readCorrupt = $reconciler->reconcile(false);
    expect($readCorrupt['mismatched'])->toBeGreaterThanOrEqual(1)
        ->and($readCorrupt['repaired'])->toBe(0)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned');

    $written = $reconciler->reconcile(true);
    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($written['repaired'])->toBeGreaterThanOrEqual(1)
        ->and($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $payoutTwoItemId);

    $again = $reconciler->reconcile(true);
    expect($again['repaired'])->toBe(0);

    // The ledger itself was never rewritten by reconciliation.
    expect($payoutOne->fresh()->status)->toBe('paid')
        ->and($reversalOne->fresh()->status)->toBe('cancelled')
        ->and($reversalTwo->fresh()->status)->toBe('paid')
        ->and($payoutTwo->fresh()->status)->toBe('paid');
});

test('reconciliation recreates a missing allocation from the ledger', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);

    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();

    $reconciler = app(CommissionPayoutAllocationReconciler::class);
    $read = $reconciler->reconcile(false);
    expect($read['mismatched'])->toBeGreaterThanOrEqual(1)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->exists())->toBeFalse();

    $reconciler->reconcile(true);
    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $payout->items->first()->id);
});

test('double effective payments are flagged anomalous instead of picking a winner', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);

    // A second, independently inserted paid payout for the same commission.
    $secondPayoutId = DB::table('commission_payouts')->insertGetId([
        'payout_number' => 'PB-DUP-1',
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
        'payout_id' => $secondPayoutId,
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

    $reconciler = app(CommissionPayoutAllocationReconciler::class);
    $read = $reconciler->reconcile(false);
    expect($read['anomalous'])->toBeGreaterThanOrEqual(1);

    $reconciler->reconcile(true);
    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect((bool) $allocation->is_anomalous)->toBeTrue()
        ->and($allocation->anomaly_note)->toContain('lebih dari satu pembayaran efektif');

    // Both ledger rows survive; nothing was silently chosen or deleted.
    expect(DB::table('commission_payout_items')->where('commission_id', $commission->id)->where('status', 'paid')->count())->toBe(2);
});

test('invalid ledger totals are detected as anomalies without touching the ledger', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2cPaidPayout($approver, $creator, $finalizer);

    DB::table('commission_payouts')->where('id', $payout->id)->update(['total_amount' => 555555]);

    $reconciler = app(CommissionPayoutAllocationReconciler::class);
    $read = $reconciler->reconcile(false);

    expect($read['anomalous'])->toBeGreaterThanOrEqual(1)
        ->and(DB::table('commission_payouts')->where('id', $payout->id)->value('total_amount'))->toBe(555555);

    $reconciler->reconcile(true);
    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect((bool) $allocation->is_anomalous)->toBeTrue()
        ->and($allocation->anomaly_note)->toContain('tidak konsisten');
});

test('paid legacy commissions without a referrer reconcile as a consistent paid_legacy lane', function () {
    $approver = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $commission = phase2cCommission(phase2cApplication(), $approver, [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $report = app(CommissionPayoutAllocationReconciler::class)->reconcile(false);
    $detailForCommission = collect($report['details'])->firstWhere('commission_id', $commission->id);

    expect($detailForCommission)->toBeNull()
        ->and($report['anomalous'])->toBe(0);
});

function phase2cEligibleSnippet(User $approver): array
{
    $referrer = phase2cReferrer();
    $application = phase2cApplication();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2cCommission($application->fresh(), $approver);
    phase2cAllocation($commission);

    return [$referrer, $application->fresh(), $commission, null];
}
