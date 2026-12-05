<?php

use App\Enums\PaymentStatus;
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
use App\Services\CommissionPayoutService;
use App\Services\CommissionService;
use App\Services\ReferrerLinkService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2bCategory(string $name): ReferralCategory
{
    return ReferralCategory::query()->where('name', $name)->firstOrFail();
}

function phase2bApplication(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $category = phase2bCategory('Mahasiswa Aktif');
    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2bReferrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => phase2bCategory('Mahasiswa Aktif')->id,
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2bCommission(Application $application, User $approver, array $attributes = []): ReferralCommission
{
    $category = phase2bCategory('Mahasiswa Aktif');

    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => $category->id,
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => $category->name,
        'amount' => 100000,
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ], $attributes));
    $commission->save();

    return $commission;
}

function phase2bAllocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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
 * One referrer + application + approved commission + unassigned allocation.
 *
 * @return array{0: Referrer, 1: Application, 2: ReferralCommission, 3: CommissionPayoutAllocation}
 */
function phase2bEligible(User $approver, array $commissionAttributes = [], array $snapshot = []): array
{
    $referrer = phase2bReferrer();
    $application = phase2bApplication($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2bCommission($application->fresh(), $approver, $commissionAttributes);
    $allocation = phase2bAllocation($commission);

    return [$referrer, $application->fresh(), $commission, $allocation];
}

test('draft creation snapshots referrer and amounts, reserves allocations, and keeps commission status', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, $application, $commission] = phase2bEligible($approver);

    $secondApplication = phase2bApplication(['referrer_internal_id' => '202101002']);
    $secondApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $second = phase2bCommission($secondApplication->fresh(), $approver, [
        'amount' => 50000,
        'status' => 'ready_to_pay',
    ]);
    phase2bAllocation($second);

    $eligibleIds = app(CommissionPayoutService::class)
        ->eligibleCommissionsQuery($referrer->id)
        ->pluck('id')->all();
    expect($eligibleIds)->toContain($commission->id, $second->id);

    $payout = app(CommissionPayoutService::class)->createDraft($referrer, [$second->id, $commission->id], $creator, 'Batch mingguan');

    expect($payout->status)->toBe('draft')
        ->and($payout->kind)->toBe('payment')
        ->and($payout->payout_number)->toStartWith('PB-')
        ->and($payout->referrer_id)->toBe($referrer->id)
        ->and($payout->referrer_name_snapshot)->toBe('Budi Santoso')
        ->and((int) $payout->total_amount)->toBe(150000)
        ->and($payout->item_count)->toBe(2)
        ->and($payout->items)->toHaveCount(2);

    foreach ($payout->items as $item) {
        expect($item->referrer_name_snapshot)->toBe('Budi Santoso')
            ->and($item->status)->toBe('draft');
        $allocation = DB::table('commission_payout_allocations')->where('commission_id', $item->commission_id)->first();
        expect($allocation->state)->toBe('reserved')
            ->and((int) $allocation->current_payout_item_id)->toBe((int) $item->id);
    }

    expect($commission->fresh()->status->value)->toBe('approved')
        ->and($second->fresh()->status->value)->toBe('ready_to_pay')
        ->and($commission->histories()->where('event_type', 'payout_reserved')->exists())->toBeTrue();
});

test('ineligible commissions are rejected from batch creation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);
    $referrer = phase2aReferrerSafe();

    $cases = [];

    // pending approval
    [$r1, , $pending] = phase2bEligible($approver, ['status' => 'pending_approval']);
    $cases['pending'] = [$r1, $pending];

    // paid legacy allocation state
    [$r2, , $paidLegacy] = phase2bEligible($approver, ['status' => 'paid']);
    DB::table('commission_payout_allocations')->where('commission_id', $paidLegacy->id)
        ->update(['state' => 'paid_legacy']);
    $cases['paid_legacy'] = [$r2, $paidLegacy];

    // anomalous allocation
    [$r3, , $anomalous] = phase2bEligible($approver);
    DB::table('commission_payout_allocations')->where('commission_id', $anomalous->id)
        ->update(['is_anomalous' => true]);
    $cases['anomalous'] = [$r3, $anomalous];

    // missing allocation
    $missingApplication = phase2bApplication(['referrer_internal_id' => 'MISS-1']);
    $missingApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $missing = phase2bCommission($missingApplication->fresh(), $approver);
    $cases['missing allocation'] = [$referrer, $missing];

    // unlinked referrer (snapshot only)
    $unlinkedApplication = phase2bApplication(['referrer_internal_id' => 'UNLINKED-1']);
    $unlinked = phase2bCommission($unlinkedApplication, $approver, ['referrer_id' => null]);
    phase2bAllocation($unlinked);
    $cases['unlinked'] = [$referrer, $unlinked];

    foreach ($cases as $label => [$caseReferrer, $caseCommission]) {
        expect(fn () => $service->createDraft($caseReferrer, [$caseCommission->id], $creator))
            ->toThrow(RuntimeException::class, $label === 'missing allocation' ? 'allocation' : '');
    }

    // inactive referrer cannot be batched at all
    [$r4, , $activeCommission] = phase2bEligible($approver, [], ['referrer_internal_id' => 'INACTIVE-9']);
    $r4->forceFill(['is_active' => false])->save();
    expect(fn () => $service->createDraft($r4, [$activeCommission->id], $creator))
        ->toThrow(RuntimeException::class, 'nonaktif');

    // mixed referrers in one batch
    [$rA, , $commissionA] = phase2bEligible($approver);
    [$rB, , $commissionB] = phase2bEligible($approver, [], ['referrer_internal_id' => '202101555']);
    expect(fn () => $service->createDraft($rA, [$commissionA->id, $commissionB->id], $creator))
        ->toThrow(RuntimeException::class, 'sama');

    expect(fn () => $service->createDraft($rA, [], $creator))->toThrow(RuntimeException::class);
    expect(CommissionPayout::query()->count())->toBe(0);
});

function phase2aReferrerSafe(): Referrer
{
    return phase2bReferrer(['internal_id' => '202101001']);
}

test('a commission cannot enter two active batches', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);

    $service->createDraft($referrer, [$commission->id], $creator);

    expect(fn () => $service->createDraft($referrer, [$commission->id], $creator))
        ->toThrow(RuntimeException::class);

    expect(CommissionPayout::query()->count())->toBe(1)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reserved');
});

test('two concurrent transactions cannot both reserve the same commission at the database guard', function () {
    $approver = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);

    $insertPayout = function (string $number) use ($referrer): int {
        return DB::table('commission_payouts')->insertGetId([
            'payout_number' => $number,
            'referrer_id' => $referrer->id,
            'referrer_name_snapshot' => $referrer->name,
            'kind' => 'payment',
            'reverses_payout_id' => null,
            'status' => 'draft',
            'payment_method_id' => null,
            'payment_method_name_snapshot' => null,
            'total_amount' => 100000,
            'item_count' => 1,
            'is_legacy' => false,
            'paid_at' => null,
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
        ]);
    };

    $payoutA = $insertPayout('PB-CONC-A-1');
    $payoutB = $insertPayout('PB-CONC-B-1');

    // The second PDO connection can only contend on rows it can see, so
    // commit the setup (and clean up explicitly at the end) instead of
    // relying on the test transaction rollback for this one test.
    DB::commit();

    $config = config('database.connections.mysql');
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['host'], $config['port'] ?? 3306, $config['database'], $config['charset'] ?? 'utf8mb4');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $pdoA = new PDO($dsn, $config['username'], $config['password'], $options);
    $pdoB = new PDO($dsn, $config['username'], $config['password'], $options);

    $insertItemSql = 'INSERT INTO commission_payout_items
        (payout_id, commission_id, referrer_id, referrer_name_snapshot, payout_kind, amount, previous_commission_status, status, reverses_item_id, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())';
    $params = fn (int $payoutId) => [$payoutId, $commission->id, $referrer->id, $referrer->name, 'payment', 100000, 'approved', 'draft'];

    try {
        $pdoB->exec('SET innodb_lock_wait_timeout = 2');
        $pdoA->beginTransaction();
        $pdoA->prepare($insertItemSql)->execute($params($payoutA));

        // Second connection now contends for the same generated draft key.
        $blocked = false;
        try {
            $pdoB->beginTransaction();
            $pdoB->prepare($insertItemSql)->execute($params($payoutB));
        } catch (PDOException) {
            $blocked = true;
            if ($pdoB->inTransaction()) {
                $pdoB->rollBack();
            }
        }
        expect($blocked)->toBeTrue();

        $pdoA->rollBack();

        // After the first transaction releases, the reservation succeeds.
        $pdoB->beginTransaction();
        $pdoB->prepare($insertItemSql)->execute($params($payoutB));
        $pdoB->commit();

        $visibleCount = DB::table('commission_payout_items')->where('commission_id', $commission->id)->count();
        expect($visibleCount)->toBe(1);
    } finally {
        if ($pdoA->inTransaction()) {
            $pdoA->rollBack();
        }
        if ($pdoB->inTransaction()) {
            $pdoB->rollBack();
        }

        DB::table('commission_payout_items')->where('commission_id', $commission->id)->delete();
        DB::table('commission_payouts')->whereIn('id', [$payoutA, $payoutB])->delete();
        DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();
        ReferralCommission::query()->whereKey($commission->id)->delete();
        Application::query()->whereKey($commission->application_id)->delete();
        Referrer::query()->whereKey($referrer->id)->delete();
    }
});

test('cancelling a draft releases allocations and allows a fresh batch', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);

    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cancelled = $service->cancelDraft($payout, $creator, 'Salah pilih batch.');

    expect($cancelled->status)->toBe('cancelled')
        ->and($cancelled->cancellation_reason)->toBe('Salah pilih batch.')
        ->and($cancelled->items->first()->status)->toBe('released')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned')
        ->and($commission->fresh()->status->value)->toBe('approved');

    $replacement = $service->createDraft($referrer, [$commission->id], $creator);
    expect($replacement->status)->toBe('draft')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reserved');
});

test('draft items can be added and removed with totals and allocations following', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);

    $secondApplication = phase2bApplication(['referrer_internal_id' => '202101002']);
    $secondApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $second = phase2bCommission($secondApplication->fresh(), $approver, ['amount' => 50000]);
    phase2bAllocation($second);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);

    $payout = $service->addItems($payout, [$second->id], $creator);
    expect((int) $payout->total_amount)->toBe(150000)
        ->and($payout->item_count)->toBe(2);

    $secondItem = $payout->items->firstWhere('commission_id', $second->id);
    $payout = $service->removeItem($payout, $secondItem, $creator, 'Tidak jadi dibayarkan sekarang.');

    expect((int) $payout->total_amount)->toBe(100000)
        ->and($payout->item_count)->toBe(1)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $second->id)->value('state'))->toBe('unassigned')
        ->and($second->fresh()->status->value)->toBe('approved');
});

test('cash finalization completes the payout without proof or reference', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    $completed = $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Dibayar tunai di loket.');

    $commission->refresh();
    expect($completed->status)->toBe('paid')
        ->and($completed->payment_method_id)->toBe($cash->id)
        ->and($completed->payment_method_name_snapshot)->toBe($cash->name)
        ->and($completed->proof_path)->toBeNull()
        ->and($completed->items->first()->status)->toBe('paid')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('paid')
        ->and($commission->status->value)->toBe('paid')
        ->and($commission->paid_by)->toBe($finalizer->id)
        ->and($commission->paid_note)->toBe('Dibayar tunai di loket.')
        ->and($commission->histories()->where('event_type', 'payout_paid')->exists())->toBeTrue();

    expect(fn () => $service->complete($payout->fresh(), $finalizer, $cash->id))
        ->toThrow(RuntimeException::class);
});

test('transfer finalization requires proof and reference; inactive methods are rejected', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $bank = PaymentMethod::query()->where('code', 'BRI')->firstOrFail();

    expect(fn () => $service->complete($payout, $finalizer, $bank->id, null, 'REF-1'))
        ->toThrow(RuntimeException::class, 'Bukti');

    $proof = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
    expect(fn () => $service->complete($payout, $finalizer, $bank->id, $proof, ''))
        ->toThrow(RuntimeException::class, 'referensi');

    expect($payout->fresh()->status)->toBe('draft')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reserved');

    $completed = $service->complete($payout, $finalizer, $bank->id, $proof, 'REF-TRANSFER-1', now()->toDateTimeString(), 'Transfer bank.');
    expect($completed->status)->toBe('paid')
        ->and($completed->transaction_reference)->toBe('REF-TRANSFER-1')
        ->and($completed->proof_path)->not->toBeNull()
        ->and($completed->proof_path)->toStartWith('pmb/commission-payouts/')
        ->and(Storage::disk('local')->exists($completed->proof_path))->toBeTrue();

    // Inactive method rejected on a fresh draft.
    $inactive = PaymentMethod::create([
        'code' => 'TESTOFF', 'name' => 'Tes Nonaktif', 'account_number' => '123',
        'account_holder' => 'Tes', 'instructions' => null, 'is_active' => false, 'is_cash' => false, 'sort_order' => 98,
    ]);
    [$r2, , $commission2] = phase2bEligible($approver, [], ['referrer_internal_id' => '202101909']);
    $payout2 = $service->createDraft($r2, [$commission2->id], $creator);
    expect(fn () => $service->complete($payout2, $finalizer, $inactive->id, UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'), 'REF-X'))
        ->toThrow(RuntimeException::class, 'tidak aktif');
});

test('maker-checker: the commission approver cannot finalize its payout', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    expect(fn () => $service->complete($payout, $approver, $cash->id))
        ->toThrow(RuntimeException::class, 'penyetuju');

    expect($payout->fresh()->status)->toBe('draft');

    $completed = $service->complete($payout, $finalizer, $cash->id);
    expect($completed->status)->toBe('paid');
});

test('inconsistent header total aborts finalization with full rollback', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);

    DB::table('commission_payouts')->where('id', $payout->id)->update(['total_amount' => 999999]);

    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    expect(fn () => $service->complete($payout, $finalizer, $cash->id))
        ->toThrow(RuntimeException::class, 'tidak konsisten');

    expect($payout->fresh()->status)->toBe('draft')
        ->and($payout->items->first()->status)->toBe('draft')
        ->and($commission->fresh()->status->value)->toBe('approved')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reserved');
});

test('overflow amounts are rejected before any payout row is written', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);

    [$referrer, , $first] = phase2bEligible($approver, ['amount' => PHP_INT_MAX]);
    $secondApplication = phase2bApplication(['referrer_internal_id' => '202101002']);
    $secondApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $second = phase2bCommission($secondApplication->fresh(), $approver, ['amount' => 1]);
    phase2bAllocation($second);

    expect(fn () => $service->createDraft($referrer, [$first->id, $second->id], $creator))
        ->toThrow(RuntimeException::class, 'melebihi batas');
    expect(CommissionPayout::query()->count())->toBe(0);

    // A single stored amount beyond PHP_INT_MAX (raw unsigned bigint) is
    // rejected by the string range check, never saturated into an int.
    $hugeApplication = phase2bApplication(['referrer_internal_id' => 'HUGE-2B']);
    $hugeApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $hugeId = DB::table('referral_commissions')->insertGetId([
        'application_id' => $hugeApplication->id,
        'referrer_id' => $referrer->id,
        'commission_rule_id' => null,
        'payment_id' => null,
        'admission_path_id' => $hugeApplication->admission_path_id,
        'referral_category_id' => $hugeApplication->referral_category_id,
        'referrer_name' => 'Budi Santoso',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => '18446744073709551615',
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
        'paid_by' => null,
        'paid_at' => null,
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
    phase2bAllocation(ReferralCommission::query()->findOrFail($hugeId));

    expect(fn () => $service->createDraft($referrer, [$hugeId], $creator))
        ->toThrow(RuntimeException::class, 'rentang aman');
    expect(CommissionPayout::query()->count())->toBe(0);
});

test('reserved commissions are protected from referrer changes and cancellation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, $application, $commission] = phase2bEligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);

    $otherMaster = phase2bReferrer(['internal_id' => '202101999', 'name' => 'Orang Baru']);
    expect(fn () => app(ReferrerLinkService::class)->link($application, $otherMaster, $creator))
        ->toThrow(RuntimeException::class, 'batch pembayaran');

    expect(fn () => app(ApplicationService::class)->recordReferrer($application, [
        'referrer_name' => 'Nama Diganti',
        'referral_category_id' => $application->referral_category_id,
        'referrer_identity' => $application->referrer_identity,
        'referrer_internal_id' => '999',
        'referrer_notes' => null,
    ], $creator))->toThrow(RuntimeException::class, 'batch pembayaran');

    expect(fn () => app(CommissionService::class)->cancel($commission->fresh(), $creator, 'Batalkan dalam draft.'))
        ->toThrow(RuntimeException::class, 'batch pembayaran');

    expect($application->fresh()->referrer_name)->toBe('Budi Santoso')
        ->and($commission->fresh()->status->value)->toBe('approved');

    $service->cancelDraft($payout, $creator, 'Lepaskan reservasi.');
    $cancelled = app(CommissionService::class)->cancel($commission->fresh(), $creator, 'Setelah draft batal.');
    expect($cancelled->status->value)->toBe('cancelled');
});

test('generated commissions receive an allocation atomically', function () {
    $application = phase2bApplication();
    $application->payment->forceFill([
        'status' => PaymentStatus::Verified->value,
        'proof_path' => 'pmb/payments/uji/bukti.pdf',
        'verified_at' => now(),
    ])->save();

    $commission = app(CommissionService::class)->generateForApplication($application->fresh());

    expect($commission)->not->toBeNull()
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned');
});

test('legacy catch-up synthesizes paid commissions and guarantees allocations', function () {
    $approver = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [$referrer, , $paidWithReferrer] = phase2bEligible($approver, [
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);
    DB::table('commission_payout_allocations')->where('commission_id', $paidWithReferrer->id)->delete();

    $paidWithout = phase2bCommission(phase2bApplication(['referrer_internal_id' => 'LEGACY-NULL']), $approver, [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    $pendingApplication = phase2bApplication(['referrer_internal_id' => 'LEGACY-PEND']);
    $pendingApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $pending = phase2bCommission($pendingApplication->fresh(), $approver, ['status' => 'pending_approval']);
    DB::table('commission_payout_allocations')->where('commission_id', $pending->id)->delete();

    $service = app(CommissionPayoutService::class);
    $report = $service->catchUpLegacyAllocations();

    expect($report['payouts_synthesized'])->toBe(1)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$paidWithReferrer->id)->exists())->toBeTrue()
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $paidWithReferrer->id)->value('state'))->toBe('paid')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $paidWithout->id)->value('state'))->toBe('paid_legacy')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $pending->id)->value('state'))->toBe('unassigned');

    $secondRun = $service->catchUpLegacyAllocations();
    expect($secondRun['payouts_synthesized'])->toBe(0)
        ->and(DB::table('commission_payouts')->where('payout_number', 'PB-LEGACY-'.$paidWithReferrer->id)->count())->toBe(1);
});

test('manual markPaid is retired and cannot bypass the payout ledger', function () {
    $approver = makeUser('keuangan');
    [$referrer, , $commission] = phase2bEligible($approver, ['status' => 'ready_to_pay']);

    expect(fn () => app(CommissionService::class)->markPaid($commission, $approver, 'manual'))
        ->toThrow(RuntimeException::class, 'batch payout');

    expect($commission->fresh()->status->value)->toBe('ready_to_pay')
        ->and(CommissionPayout::query()->where('is_legacy', false)->count())->toBe(0);
});
