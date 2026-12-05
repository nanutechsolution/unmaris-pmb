<?php

use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2aCategory(string $name): ReferralCategory
{
    return ReferralCategory::query()->where('name', $name)->firstOrFail();
}

function phase2aApplication(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $category = phase2aCategory('Mahasiswa Aktif');
    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2aReferrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => phase2aCategory('Mahasiswa Aktif')->id,
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2aCommission(Application $application, array $attributes = []): ReferralCommission
{
    $category = phase2aCategory('Mahasiswa Aktif');

    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => $category->id,
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => $category->name,
        'amount' => 100000,
        'status' => 'pending_approval',
    ], $attributes));
    $commission->save();

    return $commission;
}

function phase2aMigration(): object
{
    return require database_path('migrations/2026_12_17_110000_create_commission_payout_ledger.php');
}

function phase2aInsertPayout(array $overrides = []): int
{
    $referrer = phase2aReferrer();

    return DB::table('commission_payouts')->insertGetId(array_merge([
        'payout_number' => 'PB-TEST-'.uniqid(),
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
        'paid_by' => null,
        'transaction_reference' => null,
        'proof_path' => null,
        'paid_note' => null,
        'correction_reason' => null,
        'created_by' => null,
        'cancelled_by' => null,
        'cancelled_at' => null,
        'cancellation_reason' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

function phase2aInsertItem(int $payoutId, int $commissionId, array $overrides = []): int
{
    $payout = DB::table('commission_payouts')->where('id', $payoutId)->first();

    return DB::table('commission_payout_items')->insertGetId(array_merge([
        'payout_id' => $payoutId,
        'commission_id' => $commissionId,
        'referrer_id' => $payout->referrer_id,
        'referrer_name_snapshot' => $payout->referrer_name_snapshot,
        'payout_kind' => $payout->kind,
        'amount' => 100000,
        'previous_commission_status' => 'ready_to_pay',
        'status' => 'paid',
        'reverses_item_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

test('ledger tables, generated columns, checks, and composite foreign keys exist', function () {
    expect(Schema::hasTable('commission_payouts'))->toBeTrue()
        ->and(Schema::hasTable('commission_payout_items'))->toBeTrue()
        ->and(Schema::hasTable('commission_payout_allocations'))->toBeTrue();

    foreach (['live_reverses_payout_id', 'is_legacy', 'payment_method_name_snapshot'] as $column) {
        expect(Schema::hasColumn('commission_payouts', $column))->toBeTrue();
    }
    foreach (['draft_commission_id', 'live_reverses_item_id', 'payout_kind', 'reverses_item_id'] as $column) {
        expect(Schema::hasColumn('commission_payout_items', $column))->toBeTrue();
    }
    foreach (['current_payout_item_id', 'pending_reversal_item_id', 'is_anomalous'] as $column) {
        expect(Schema::hasColumn('commission_payout_allocations', $column))->toBeTrue();
    }

    $constraints = DB::table('information_schema.REFERENTIAL_CONSTRAINTS')
        ->where('CONSTRAINT_SCHEMA', DB::raw('DATABASE()'))
        ->pluck('CONSTRAINT_NAME')
        ->all();

    expect($constraints)->toContain('fk_payouts_reverses_referrer')
        ->and($constraints)->toContain('fk_pi_payout_referrer')
        ->and($constraints)->toContain('fk_pi_reverses_commission')
        ->and($constraints)->toContain('fk_palloc_current_commission')
        ->and($constraints)->toContain('fk_palloc_pending_commission');

    $checks = DB::table('information_schema.CHECK_CONSTRAINTS')
        ->where('CONSTRAINT_SCHEMA', DB::raw('DATABASE()'))
        ->pluck('CONSTRAINT_NAME')
        ->all();

    expect($checks)->toContain('chk_payout_kind_total')
        ->and($checks)->toContain('chk_payout_reversal_ref')
        ->and($checks)->toContain('chk_payout_item_amount_positive')
        ->and($checks)->toContain('chk_payout_item_reversal_ref')
        ->and($checks)->toContain('chk_payout_alloc_state');

    $generated = DB::table('information_schema.COLUMNS')
        ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
        ->whereIn('COLUMN_NAME', ['live_reverses_payout_id', 'draft_commission_id', 'live_reverses_item_id'])
        ->where('EXTRA', 'like', '%GENERATED%')
        ->count();
    expect($generated)->toBe(3);

    $uniqueIndexes = DB::table('information_schema.STATISTICS')
        ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
        ->where('NON_UNIQUE', 0)
        ->pluck('INDEX_NAME')
        ->unique()
        ->all();

    expect($uniqueIndexes)->toContain('payouts_live_reverses_uniq')
        ->and($uniqueIndexes)->toContain('payout_items_draft_commission_uniq')
        ->and($uniqueIndexes)->toContain('payout_items_live_reverses_uniq')
        ->and($uniqueIndexes)->toContain('payouts_id_referrer_uniq');
});

test('composite FK payout-item rejects an item whose referrer differs from the payout header', function () {
    $referrerA = phase2aReferrer();
    $referrerB = phase2aReferrer(['internal_id' => '202101002', 'name' => 'Orang Lain']);
    $commission = phase2aCommission(phase2aApplication());
    $payoutId = phase2aInsertPayout(['referrer_id' => $referrerA->id, 'referrer_name_snapshot' => $referrerA->name]);

    expect(fn () => phase2aInsertItem($payoutId, $commission->id, [
        'referrer_id' => $referrerB->id,
        'referrer_name_snapshot' => $referrerB->name,
    ]))->toThrow(QueryException::class);

    $itemId = phase2aInsertItem($payoutId, $commission->id);
    expect(DB::table('commission_payout_items')->where('id', $itemId)->exists())->toBeTrue();
});

test('composite FK reversal-header rejects a reversal pointing at another referrer payout', function () {
    $referrerA = phase2aReferrer();
    $referrerB = phase2aReferrer(['internal_id' => '202101002', 'name' => 'Orang Lain']);
    $originalId = phase2aInsertPayout(['referrer_id' => $referrerA->id, 'referrer_name_snapshot' => $referrerA->name]);

    expect(fn () => phase2aInsertPayout([
        'kind' => 'reversal',
        'referrer_id' => $referrerB->id,
        'referrer_name_snapshot' => $referrerB->name,
        'reverses_payout_id' => $originalId,
        'status' => 'draft',
        'total_amount' => -100000,
        'paid_at' => null,
    ]))->toThrow(QueryException::class);

    $reversalId = phase2aInsertPayout([
        'kind' => 'reversal',
        'referrer_id' => $referrerA->id,
        'referrer_name_snapshot' => $referrerA->name,
        'reverses_payout_id' => $originalId,
        'status' => 'draft',
        'total_amount' => -100000,
        'paid_at' => null,
        'correction_reason' => 'Koreksi uji',
    ]);
    expect(DB::table('commission_payouts')->where('id', $reversalId)->exists())->toBeTrue();
});

test('composite FK reversal-item rejects reversing an item of a different commission', function () {
    $referrer = phase2aReferrer();
    $commissionOne = phase2aCommission(phase2aApplication());
    $commissionTwo = phase2aCommission(phase2aApplication(['referrer_internal_id' => '202101777']));

    $paymentId = phase2aInsertPayout(['referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name]);
    $originalItemId = phase2aInsertItem($paymentId, $commissionOne->id);

    $reversalId = phase2aInsertPayout([
        'kind' => 'reversal',
        'referrer_id' => $referrer->id,
        'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $paymentId,
        'status' => 'draft',
        'total_amount' => -100000,
        'paid_at' => null,
        'correction_reason' => 'Koreksi uji',
    ]);

    expect(fn () => phase2aInsertItem($reversalId, $commissionTwo->id, [
        'reverses_item_id' => $originalItemId,
        'status' => 'draft',
    ]))->toThrow(QueryException::class);

    $itemId = phase2aInsertItem($reversalId, $commissionOne->id, [
        'reverses_item_id' => $originalItemId,
        'status' => 'draft',
    ]);
    expect(DB::table('commission_payout_items')->where('id', $itemId)->exists())->toBeTrue();
});

test('generated unique columns guard draft reservations and live reversals', function () {
    $referrer = phase2aReferrer();
    $commission = phase2aCommission(phase2aApplication());
    $draftOne = phase2aInsertPayout(['referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name, 'status' => 'draft', 'paid_at' => null]);
    $draftTwo = phase2aInsertPayout(['referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name, 'status' => 'draft', 'paid_at' => null]);

    $firstItem = phase2aInsertItem($draftOne, $commission->id, ['status' => 'draft']);

    expect(fn () => phase2aInsertItem($draftTwo, $commission->id, ['status' => 'draft']))
        ->toThrow(UniqueConstraintViolationException::class);

    // Releasing the first draft frees the generated key for a new reservation.
    DB::table('commission_payout_items')->where('id', $firstItem)->update(['status' => 'released']);
    $secondItem = phase2aInsertItem($draftTwo, $commission->id, ['status' => 'draft']);
    expect(DB::table('commission_payout_items')->where('id', $secondItem)->exists())->toBeTrue();

    // Live reversal guard: one live reversal per original item, freed by release.
    // A dedicated commission keeps this segment independent of the draft
    // reservation asserted above.
    $liveCommission = phase2aCommission(phase2aApplication(['referrer_internal_id' => 'LIVE-1']));
    $paidPayout = phase2aInsertPayout(['referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name]);
    $originalItem = phase2aInsertItem($paidPayout, $liveCommission->id);
    $reversalOne = phase2aInsertPayout([
        'kind' => 'reversal', 'referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $paidPayout, 'status' => 'draft', 'total_amount' => -100000, 'paid_at' => null,
        'correction_reason' => 'uji',
    ]);
    $reversalItem = phase2aInsertItem($reversalOne, $liveCommission->id, [
        'reverses_item_id' => $originalItem,
        'status' => 'draft',
    ]);

    // A second live reversal header for the same original payout is refused
    // by the generated unique column before any item is even written.
    expect(fn () => phase2aInsertPayout([
        'kind' => 'reversal', 'referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $paidPayout, 'status' => 'draft', 'total_amount' => -100000, 'paid_at' => null,
        'correction_reason' => 'uji',
    ]))->toThrow(UniqueConstraintViolationException::class);

    // Cancelling the first reversal (items released, header cancelled)
    // frees the generated key so a fresh reversal attempt can be created.
    DB::table('commission_payout_items')->where('id', $reversalItem)->update(['status' => 'released']);
    DB::table('commission_payouts')->where('id', $reversalOne)->update(['status' => 'cancelled']);

    $reversalTwo = phase2aInsertPayout([
        'kind' => 'reversal', 'referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $paidPayout, 'status' => 'draft', 'total_amount' => -100000, 'paid_at' => null,
        'correction_reason' => 'uji lagi',
    ]);
    $replacement = phase2aInsertItem($reversalTwo, $liveCommission->id, [
        'reverses_item_id' => $originalItem,
        'status' => 'draft',
    ]);
    expect(DB::table('commission_payout_items')->where('id', $replacement)->exists())->toBeTrue();
});

test('CHECK constraints enforce nominal signs, reversal references, and allocation patterns', function () {
    $referrer = phase2aReferrer();
    $commission = phase2aCommission(phase2aApplication());
    $payoutId = phase2aInsertPayout(['referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name]);

    expect(fn () => phase2aInsertItem($payoutId, $commission->id, ['amount' => 0]))
        ->toThrow(QueryException::class);

    $originalItem = phase2aInsertItem($payoutId, $commission->id);

    // Payment items must not carry a reversal reference.
    $otherCommission = phase2aCommission(phase2aApplication(['referrer_internal_id' => 'X-CHECK-1']));
    expect(fn () => phase2aInsertItem($payoutId, $otherCommission->id, [
        'reverses_item_id' => $originalItem,
    ]))->toThrow(QueryException::class);

    // Reversal items must carry a reversal reference.
    $reversalId = phase2aInsertPayout([
        'kind' => 'reversal', 'referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $payoutId, 'status' => 'draft', 'total_amount' => -100000, 'paid_at' => null,
        'correction_reason' => 'uji',
    ]);
    expect(fn () => phase2aInsertItem($reversalId, $commission->id, ['status' => 'draft']))
        ->toThrow(QueryException::class);

    // Header total signs per kind.
    expect(fn () => phase2aInsertPayout(['total_amount' => -5]))->toThrow(QueryException::class);
    expect(fn () => phase2aInsertPayout([
        'kind' => 'reversal', 'referrer_id' => $referrer->id, 'referrer_name_snapshot' => $referrer->name,
        'reverses_payout_id' => $payoutId, 'status' => 'draft', 'total_amount' => 100000, 'paid_at' => null,
        'correction_reason' => 'uji',
    ]))->toThrow(QueryException::class);

    // Allocation state patterns.
    $allocationCommission = phase2aCommission(phase2aApplication(['referrer_internal_id' => 'X-CHECK-2']));
    expect(fn () => DB::table('commission_payout_allocations')->insert([
        'commission_id' => $allocationCommission->id,
        'state' => 'reserved',
        'current_payout_item_id' => null,
        'pending_reversal_item_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('legacy synthesis creates a faithful payout for paid commissions with a referrer', function () {
    $payer = makeUser('keuangan');
    $master = phase2aReferrer(['name' => 'Nama Master Terkini']);
    $application = phase2aApplication();
    $paidAt = now()->subDays(9)->startOfHour();
    $commission = phase2aCommission($application, [
        'referrer_id' => $master->id,
        'referrer_name' => 'Nama Snapshot Lama',
        'amount' => 150000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => $paidAt,
        'paid_note' => 'Dibayar manual via sekretariat.',
    ]);
    $commissionBefore = $commission->only([
        'status', 'amount', 'referrer_name', 'referral_category_id',
        'referrer_id', 'paid_by', 'paid_at', 'paid_note',
    ]);

    $report = phase2aMigration()->synthesizeLegacyPayouts();

    $payout = DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->first();
    $item = DB::table('commission_payout_items')->where('commission_id', $commission->id)->first();
    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();

    expect($report['payouts_synthesized'])->toBe(1)
        ->and($payout)->not->toBeNull()
        ->and((bool) $payout->is_legacy)->toBeTrue()
        ->and($payout->kind)->toBe('payment')
        ->and($payout->status)->toBe('paid')
        ->and($payout->referrer_id)->toBe($master->id)
        ->and($payout->referrer_name_snapshot)->toBe('Nama Snapshot Lama')
        ->and($payout->payment_method_id)->toBeNull()
        ->and($payout->payment_method_name_snapshot)->toBeNull()
        ->and($payout->proof_path)->toBeNull()
        ->and($payout->transaction_reference)->toBeNull()
        ->and((int) $payout->total_amount)->toBe(150000)
        ->and((int) $payout->paid_by)->toBe($payer->id)
        ->and($payout->paid_at)->toBe($paidAt->toDateTimeString())
        ->and($payout->paid_note)->toBe('Dibayar manual via sekretariat.')
        ->and($item)->not->toBeNull()
        ->and($item->payout_id)->toBe($payout->id)
        ->and($item->status)->toBe('paid')
        ->and($item->payout_kind)->toBe('payment')
        ->and($item->referrer_name_snapshot)->toBe('Nama Snapshot Lama')
        ->and((int) $item->amount)->toBe(150000)
        ->and($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $item->id);

    $commissionAfter = $commission->fresh()->only(array_keys($commissionBefore));
    $commissionAfter['paid_at'] = $commissionAfter['paid_at']?->toDateTimeString();
    $commissionBefore['paid_at'] = $commissionBefore['paid_at']?->toDateTimeString();
    expect($commissionAfter)->toBe($commissionBefore);
});

test('legacy synthesis maps paid commissions without a referrer to paid_legacy without inventing a payout', function () {
    $commission = phase2aCommission(phase2aApplication(), [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => makeUser('keuangan')->id,
        'paid_at' => now(),
    ]);

    phase2aMigration()->synthesizeLegacyPayouts();

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();

    expect(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->exists())->toBeFalse()
        ->and(DB::table('commission_payout_items')->where('commission_id', $commission->id)->exists())->toBeFalse()
        ->and($allocation->state)->toBe('paid_legacy')
        ->and($allocation->current_payout_item_id)->toBeNull()
        ->and((bool) $allocation->is_anomalous)->toBeFalse()
        ->and($allocation->anomaly_note)->not->toBeNull();
});

test('synthesis is idempotent and recovers allocations and items after an interrupted run', function () {
    $master = phase2aReferrer();
    $commission = phase2aCommission(phase2aApplication(), [
        'referrer_id' => $master->id,
        'status' => 'paid',
        'paid_by' => makeUser('keuangan')->id,
        'paid_at' => now(),
    ]);
    $migration = phase2aMigration();

    $first = $migration->synthesizeLegacyPayouts();
    $second = $migration->synthesizeLegacyPayouts();

    expect($first['payouts_synthesized'])->toBe(1)
        ->and($second['payouts_synthesized'])->toBe(0)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->count())->toBe(1)
        ->and(DB::table('commission_payout_items')->where('commission_id', $commission->id)->count())->toBe(1)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->count())->toBe(1);

    // Simulate an interruption after the item was written but before the
    // allocation: remove both, then re-run; the payout must be reused.
    $payoutId = DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->value('id');
    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();
    DB::table('commission_payout_items')->where('commission_id', $commission->id)->delete();

    $third = $migration->synthesizeLegacyPayouts();

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    $item = DB::table('commission_payout_items')->where('commission_id', $commission->id)->first();

    expect($third['payouts_synthesized'])->toBe(0)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->count())->toBe(1)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->value('id'))->toBe($payoutId)
        ->and($item)->not->toBeNull()
        ->and($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $item->id);
});

test('out-of-range legacy amounts become anomalous paid_legacy rows without synthesis', function () {
    $master = phase2aReferrer();
    $application = phase2aApplication();
    $payer = makeUser('keuangan');

    $hugeId = DB::table('referral_commissions')->insertGetId([
        'application_id' => $application->id,
        'referrer_id' => $master->id,
        'commission_rule_id' => null,
        'payment_id' => null,
        'admission_path_id' => $application->admission_path_id,
        'referral_category_id' => $application->referral_category_id,
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => '18446744073709551615',
        'status' => 'paid',
        'approved_by' => null,
        'approved_at' => null,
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

    $zero = phase2aCommission(phase2aApplication(['referrer_internal_id' => 'ZERO-1']), [
        'referrer_id' => $master->id,
        'status' => 'paid',
        'amount' => 0,
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    $report = phase2aMigration()->synthesizeLegacyPayouts();

    $hugeAllocation = DB::table('commission_payout_allocations')->where('commission_id', $hugeId)->first();
    $zeroAllocation = DB::table('commission_payout_allocations')->where('commission_id', $zero->id)->first();

    expect(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$hugeId)->exists())->toBeFalse()
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$zero->id)->exists())->toBeFalse()
        ->and($hugeAllocation->state)->toBe('paid_legacy')
        ->and((bool) $hugeAllocation->is_anomalous)->toBeTrue()
        ->and((bool) $zeroAllocation->is_anomalous)->toBeTrue()
        ->and($report['anomalies'])->toBeGreaterThanOrEqual(2);
});

test('every commission ends up with exactly one allocation after synthesis', function () {
    $pending = phase2aCommission(phase2aApplication());
    $cancelled = phase2aCommission(phase2aApplication(['referrer_internal_id' => 'CAN-1']), [
        'status' => 'cancelled',
        'cancellation_type' => 'final',
        'cancelled_by' => makeUser('keuangan')->id,
        'cancelled_at' => now(),
        'cancellation_reason' => 'final',
    ]);

    phase2aMigration()->synthesizeLegacyPayouts();

    foreach ([$pending, $cancelled] as $commission) {
        $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
        expect($allocation)->not->toBeNull()
            ->and($allocation->state)->toBe('unassigned');
    }

    expect(DB::table('commission_payout_allocations')->count())
        ->toBe(DB::table('referral_commissions')->count());
});

test('rollback drops only the new ledger tables and re-running restores them', function () {
    $master = phase2aReferrer();
    $application = phase2aApplication();
    $commission = phase2aCommission($application, [
        'referrer_id' => $master->id,
        'status' => 'paid',
        'paid_by' => makeUser('keuangan')->id,
        'paid_at' => now(),
        'paid_note' => 'Tetap utuh.',
    ]);
    $before = $commission->only(['status', 'amount', 'referrer_name', 'referrer_id', 'paid_note']);
    $applicationBefore = $application->only(['referrer_name', 'referral_category_id', 'referrer_internal_id']);

    $migration = phase2aMigration();

    try {
        $migration->down();

        expect(Schema::hasTable('commission_payouts'))->toBeFalse()
            ->and($commission->fresh()->only(array_keys($before)))->toBe($before)
            ->and($application->fresh()->only(array_keys($applicationBefore)))->toBe($applicationBefore);

        $migration->up();

        expect(Schema::hasTable('commission_payouts'))->toBeTrue()
            ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->exists())->toBeTrue()
            ->and($commission->fresh()->only(array_keys($before)))->toBe($before);
    } finally {
        // DDL commits implicitly in MySQL; clean up explicitly so this test
        // cannot leak rows into other tests sharing the database.
        if (Schema::hasTable('commission_payout_allocations')) {
            DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();
        }
        if (Schema::hasTable('commission_payout_items')) {
            DB::table('commission_payout_items')->where('commission_id', $commission->id)->delete();
        }
        if (Schema::hasTable('commission_payouts')) {
            DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$commission->id)->delete();
        }
        ReferralCommission::query()->whereKey($commission->id)->delete();
        Application::query()->whereKey($application->id)->delete();
        Referrer::query()->whereKey($master->id)->delete();
    }
});
