<?php

use App\Livewire\Admin\Referrals\Reconciliation;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\CommissionPayout;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2d5Application(array $snapshot = []): Application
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

function phase2d5Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2d5Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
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

function phase2d5Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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
 * @return array{0: Referrer, 1: Application, 2: ReferralCommission, 3: CommissionPayout}
 */
function phase2d5PaidPayout(User $approver, User $creator, User $finalizer, ?Referrer $referrer = null, array $snapshot = []): array
{
    $referrer ??= phase2d5Referrer();
    $application = phase2d5Application($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d5Commission($application->fresh(), $approver);
    phase2d5Allocation($commission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $payout = $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Dibayar.');

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}

function phase2d5CorruptAllocation(ReferralCommission $commission): void
{
    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)
        ->update(['state' => 'unassigned', 'current_payout_item_id' => null, 'pending_reversal_item_id' => null]);
}

test('reconciliation page requires the referrals permission', function () {
    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.reconciliation'))->assertForbidden();

    $this->actingAs(makeUser('panitia_seleksi'));
    $this->get(route('admin.referrals.reconciliation'))->assertForbidden();

    $this->actingAs(makeUser('keuangan'));
    Livewire::test(Reconciliation::class)
        ->assertOk()
        ->assertSee('Periksa Rekonsiliasi')
        ->assertSet('report', null);
});

test('read-only reconciliation shows actual versus expected without writing anything', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d5PaidPayout($approver, $creator, $finalizer);
    phase2d5CorruptAllocation($commission);

    $allocationsBefore = DB::table('commission_payout_allocations')->get()->toArray();
    $payoutsBefore = DB::table('commission_payouts')->get()->toArray();
    $itemsBefore = DB::table('commission_payout_items')->get()->toArray();
    $commissionsBefore = DB::table('referral_commissions')->get()->toArray();

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSet('report.mode', 'read_only')
        ->assertSee('unassigned')
        ->assertSee('paid')
        ->assertSee($payout->payout_number);

    expect(DB::table('commission_payout_allocations')->get()->toArray())->toEqual($allocationsBefore)
        ->and(DB::table('commission_payouts')->get()->toArray())->toEqual($payoutsBefore)
        ->and(DB::table('commission_payout_items')->get()->toArray())->toEqual($itemsBefore)
        ->and(DB::table('referral_commissions')->get()->toArray())->toEqual($commissionsBefore);
});

test('write mode requires a prior read-only check and explicit invocation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission] = phase2d5PaidPayout($approver, $creator, $finalizer);
    phase2d5CorruptAllocation($commission);

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runWrite')
        ->assertHasErrors('reconcile');

    expect(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned');
});

test('write mode repairs only the allocation and leaves ledger and commission untouched', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d5PaidPayout($approver, $creator, $finalizer);
    phase2d5CorruptAllocation($commission);

    $payoutBefore = DB::table('commission_payouts')->where('id', $payout->id)->first();
    $itemsBefore = DB::table('commission_payout_items')->where('payout_id', $payout->id)->first();
    $commissionBefore = DB::table('referral_commissions')->where('id', $commission->id)->first();

    $this->actingAs($approver);
    $component = Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->call('runWrite')
        ->assertHasNoErrors();

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $itemsBefore->id)
        ->and(DB::table('commission_payouts')->where('id', $payout->id)->first())->toEqual($payoutBefore)
        ->and(DB::table('commission_payout_items')->where('id', $itemsBefore->id)->first())->toEqual($itemsBefore)
        ->and(DB::table('referral_commissions')->where('id', $commission->id)->first())->toEqual($commissionBefore);

    // Idempotent: a second write changes nothing.
    $allocationAfterFirstWrite = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    $component->call('runWrite')->assertHasNoErrors();
    expect(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first())
        ->toEqual($allocationAfterFirstWrite);
});

test('missing allocations are reported and recreated by write mode', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d5PaidPayout($approver, $creator, $finalizer);

    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSee('Allocation hilang')
        ->call('runWrite')
        ->assertHasNoErrors();

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $payout->items->first()->id);
});

test('double effective payments stay anomalous after write mode', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , $commission, $payout] = phase2d5PaidPayout($approver, $creator, $finalizer);

    $secondId = DB::table('commission_payouts')->insertGetId([
        'payout_number' => 'PB-DUP-2D5',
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

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSee('lebih dari satu pembayaran efektif')
        ->call('runWrite')
        ->assertHasNoErrors()
        ->assertSee('lebih dari satu pembayaran efektif');

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect((bool) $allocation->is_anomalous)->toBeTrue()
        ->and(DB::table('commission_payout_items')->where('commission_id', $commission->id)->where('status', 'paid')->count())->toBe(2);
});

test('invalid ledger relationships are surfaced as anomalies', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d5PaidPayout($approver, $creator, $finalizer);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Uji invalid.');
    DB::table('commission_payout_items')->where('id', $reversal->items->first()->id)
        ->update(['amount' => 999999]);

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSee('nominalnya berbeda');
});

test('paid legacy commissions are listed without any manual conversion action', function () {
    $approver = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $application = phase2d5Application();
    $commission = phase2d5Commission($application, $approver, [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->assertOk()
        ->assertSee($application->registration_number)
        ->assertSee('paid_legacy')
        ->assertDontSee('wire:click="runWrite" Perbaiki', false);
});

test('scoped officers only see their visible commissions in reconciliation results', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();

    [$referrer, $visibleApplication, $visibleCommission] = phase2d5PaidPayout($approver, $creator, $finalizer);
    $visibleApplication->forceFill(['admission_wave_id' => $wave->id])->save();
    phase2d5CorruptAllocation($visibleCommission);

    [, $hiddenApplication, $hiddenCommission] = phase2d5PaidPayout($approver, $creator, $finalizer, $referrer, ['referrer_internal_id' => '202101002']);
    phase2d5CorruptAllocation($hiddenCommission);

    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $this->actingAs($scoped);
    $component = Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSet('report.total', 1)
        ->assertSee($visibleApplication->registration_number)
        ->assertDontSee($hiddenApplication->registration_number);

    $component->call('runWrite')->assertHasNoErrors();

    expect(DB::table('commission_payout_allocations')->where('commission_id', $visibleCommission->id)->value('state'))->toBe('paid')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $hiddenCommission->id)->value('state'))->toBe('unassigned');
});

test('tampered report payload does not influence server-side reconciliation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission] = phase2d5PaidPayout($approver, $creator, $finalizer);
    phase2d5CorruptAllocation($commission);

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->set('report', ['mode' => 'write', 'total' => 9999, 'consistent' => 9999])
        ->call('runReadOnly')
        ->assertSet('report.mode', 'read_only')
        ->assertSet('report.total', 1);
});

test('opening the page never runs proof cleanup', function () {
    Storage::fake('local');
    $path = 'pmb/commission-payouts/999/bukti-yatim.pdf';
    Storage::disk('local')->put($path, 'yatim');
    touch(Storage::disk('local')->path($path), now()->subDays(4)->timestamp);

    $this->actingAs(makeUser('keuangan'));
    $this->get(route('admin.referrals.reconciliation'))->assertOk();

    expect(Storage::disk('local')->exists($path))->toBeTrue();
});

test('reconciliation scales over many commissions in one pass', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');

    for ($i = 0; $i < 12; $i++) {
        phase2d5PaidPayout($approver, $creator, $finalizer);
    }

    $this->actingAs($approver);
    Livewire::test(Reconciliation::class)
        ->call('runReadOnly')
        ->assertSet('report.total', 12)
        ->assertSet('report.consistent', 12)
        ->assertSet('report.anomalous', 0);
});
