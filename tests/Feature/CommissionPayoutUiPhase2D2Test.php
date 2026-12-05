<?php

use App\Livewire\Admin\Referrals\PayoutCreate;
use App\Livewire\Admin\Referrals\Payouts;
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
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2d2Category(): ReferralCategory
{
    return ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->firstOrFail();
}

function phase2d2Application(array $snapshot = []): Application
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
        'referral_category_id' => phase2d2Category()->id,
        'referral_category_name' => 'Mahasiswa Aktif',
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2d2Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => phase2d2Category()->id,
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2d2Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
{
    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => phase2d2Category()->id,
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

function phase2d2Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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

function phase2d2Eligible(User $approver, ?Referrer $referrer = null, array $commissionAttributes = [], array $snapshot = []): array
{
    $referrer ??= phase2d2Referrer();
    $application = phase2d2Application($snapshot);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d2Commission($application->fresh(), $approver, $commissionAttributes);
    $allocation = phase2d2Allocation($commission);

    return [$referrer, $application->fresh(), $commission, $allocation];
}

function phase2d2Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

function phase2d2PaidPayout(User $approver, User $creator, User $finalizer): array
{
    [$referrer, $application, $commission] = phase2d2Eligible($approver);
    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $payout = $service->complete($payout, $finalizer, phase2d2Cash()->id, null, null, now()->toDateTimeString(), 'Tunai.');

    return [$referrer, $application, $commission->fresh(), $payout];
}

test('payout pages are forbidden without the referrals permission', function () {
    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.payouts'))->assertForbidden();
    $this->get(route('admin.referrals.payouts.create'))->assertForbidden();

    $this->actingAs(makeUser('panitia_seleksi'));
    $this->get(route('admin.referrals.payouts'))->assertForbidden();
    $this->get(route('admin.referrals.payouts.create'))->assertForbidden();
});

test('batch list separates payment and reversal and supports filters', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, $application, $commission, $payment] = phase2d2PaidPayout($approver, $creator, $finalizer);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payment, $creator, 'Koreksi batch uji.');
    $service->completeReversal($reversal, $finalizer, phase2d2Cash()->id);

    // A fresh draft payment for the same referrer (commission restored to
    // approved by the reversal, so it can be batched again).
    $draft = $service->createDraft($referrer, [$commission->id], $creator);

    $this->actingAs($approver);
    Livewire::test(Payouts::class)
        ->assertOk()
        ->assertSee($payment->payout_number)
        ->assertSee($draft->payout_number)
        ->assertDontSee($reversal->payout_number)
        ->set('kindTab', 'reversal')
        ->assertSee($reversal->payout_number)
        ->assertDontSee($payment->payout_number)
        ->set('kindTab', 'payment')
        ->set('search', $payment->payout_number)
        ->assertSee($payment->payout_number)
        ->assertDontSee($draft->payout_number)
        ->set('search', '')
        ->set('status', 'draft')
        ->assertSee($draft->payout_number)
        ->assertDontSee($payment->payout_number)
        ->set('status', '')
        ->set('referrerId', (string) $referrer->id)
        ->assertSee($payment->payout_number)
        ->set('methodId', (string) phase2d2Cash()->id)
        ->assertSee($payment->payout_number)
        ->set('methodId', '')
        ->set('periodId', (string) $application->admission_period_id)
        ->assertSee($payment->payout_number)
        ->set('periodId', '')
        ->set('dateFrom', now()->subDay()->toDateString())
        ->set('dateTo', now()->addDay()->toDateString())
        ->assertSee($payment->payout_number);
});

test('batch list paginates results', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $numbers = [];
    for ($i = 0; $i < 16; $i++) {
        [, , , $payout] = phase2d2PaidPayout($approver, $creator, $finalizer);
        $numbers[] = $payout->payout_number;
    }

    $this->actingAs($approver);
    Livewire::test(Payouts::class)
        ->assertOk()
        ->call('gotoPage', 1)
        ->assertSee($numbers[15])
        ->assertDontSee($numbers[0])
        ->call('gotoPage', 2)
        ->assertSee($numbers[0]);
});

test('legacy batches are clearly marked without edit actions', function () {
    $approver = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $referrer = phase2d2Referrer();
    $application = phase2d2Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d2Commission($application->fresh(), $approver, [
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $this->actingAs($approver);
    Livewire::test(Payouts::class)
        ->assertOk()
        ->assertSee('PB-LEGACY-'.$commission->id)
        ->assertSee('Legacy')
        ->assertDontSee('wire:click="complete', false);
});

test('create page only offers active referrers that have eligible commissions', function () {
    $approver = makeUser('keuangan');

    [$activeReferrer] = phase2d2Eligible($approver);

    $inactiveReferrer = phase2d2Referrer(['name' => 'Referer Nonaktif Unik', 'internal_id' => 'NONAKTIF-1', 'is_active' => false]);
    $inactiveApplication = phase2d2Application(['referrer_internal_id' => 'NONAKTIF-1']);
    $inactiveApplication->forceFill(['referrer_id' => $inactiveReferrer->id])->save();
    $inactiveCommission = phase2d2Commission($inactiveApplication->fresh(), $approver);
    phase2d2Allocation($inactiveCommission);

    $emptyReferrer = phase2d2Referrer(['name' => 'Referer Kosong Unik', 'internal_id' => 'KOSONG-1']);

    $this->actingAs($approver);
    Livewire::test(PayoutCreate::class)
        ->assertOk()
        ->assertSee($activeReferrer->name)
        ->assertDontSee('Referer Nonaktif Unik')
        ->assertDontSee('Referer Kosong Unik');
});

test('create page lists only eligible commissions of the chosen referrer', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, $eligibleApplication, $eligible] = phase2d2Eligible($approver);

    $pendingApplication = phase2d2Application(['referrer_internal_id' => 'PENDING-1']);
    $pendingApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $pending = phase2d2Commission($pendingApplication->fresh(), $approver, ['status' => 'pending_approval']);
    phase2d2Allocation($pending);

    $anomalousApplication = phase2d2Application(['referrer_internal_id' => 'ANOM-1']);
    $anomalousApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $anomalous = phase2d2Commission($anomalousApplication->fresh(), $approver);
    phase2d2Allocation($anomalous, ['is_anomalous' => true]);

    $otherReferrer = phase2d2Referrer(['internal_id' => 'LAIN-1', 'name' => 'Referer Lain']);
    $otherApplication = phase2d2Application(['referrer_internal_id' => 'LAIN-1']);
    $otherApplication->forceFill(['referrer_id' => $otherReferrer->id])->save();
    $other = phase2d2Commission($otherApplication->fresh(), $approver);
    phase2d2Allocation($other);

    $this->actingAs($approver);
    Livewire::test(PayoutCreate::class)
        ->set('referrerId', $referrer->id)
        ->assertSet('referrerId', $referrer->id)
        ->assertSee($eligibleApplication->registration_number)
        ->assertDontSee($pendingApplication->registration_number)
        ->assertDontSee($anomalousApplication->registration_number)
        ->assertDontSee($otherApplication->registration_number);
});

test('draft creation through the page reserves allocations via the service', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $first] = phase2d2Eligible($approver);

    $secondApplication = phase2d2Application(['referrer_internal_id' => '202101002']);
    $secondApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $second = phase2d2Commission($secondApplication->fresh(), $approver, ['amount' => 50000]);
    phase2d2Allocation($second);

    $this->actingAs($creator);
    $component = Livewire::test(PayoutCreate::class)
        ->set('referrerId', $referrer->id)
        ->set('selectedIds', [$first->id, $second->id])
        ->call('saveDraft');

    $payout = CommissionPayout::query()->firstOrFail();
    $component->assertSet('createdPayoutNumber', $payout->payout_number)
        ->assertHasNoErrors();

    expect($payout->status)->toBe('draft')
        ->and((int) $payout->total_amount)->toBe(150000)
        ->and($payout->items)->toHaveCount(2)
        ->and(DB::table('commission_payout_allocations')->whereIn('commission_id', [$first->id, $second->id])->pluck('state')->all())
        ->toBe(['reserved', 'reserved']);
});

test('tampered selection of another referrer commission is rejected by the service', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $own] = phase2d2Eligible($approver);
    [, , $other] = phase2d2Eligible($approver, null, [], ['referrer_internal_id' => '202101777']);

    $this->actingAs($creator);
    Livewire::test(PayoutCreate::class)
        ->set('referrerId', $referrer->id)
        ->set('selectedIds', [$own->id, $other->id])
        ->call('saveDraft')
        ->assertHasErrors('create');

    expect(CommissionPayout::query()->count())->toBe(0);
});

test('eligibility changed before saving is rejected and the list reloads', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, $application, $commission] = phase2d2Eligible($approver);

    $this->actingAs($creator);
    $component = Livewire::test(PayoutCreate::class)
        ->set('referrerId', $referrer->id)
        ->set('selectedIds', [$commission->id]);

    // Another officer reserves the same commission first.
    app(CommissionPayoutService::class)->createDraft($referrer, [$commission->id], $approver);

    $component->call('saveDraft')
        ->assertHasErrors('create')
        ->assertSet('selectedIds', []);

    expect(CommissionPayout::query()->count())->toBe(1);
});

test('large amounts are displayed at full precision in the summary', function () {
    $approver = makeUser('keuangan');
    [$referrer, , $commission] = phase2d2Eligible($approver, null, ['amount' => 9007199254740993]);

    $this->actingAs($approver);
    Livewire::test(PayoutCreate::class)
        ->set('referrerId', $referrer->id)
        ->set('selectedIds', [$commission->id])
        ->assertSee('9.007.199.254.740.993');
});

test('legacy catch-up never overwrites operational allocations', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');

    // reserved
    [$referrer, , $reserved] = phase2d2Eligible($approver);
    $service = app(CommissionPayoutService::class);
    $draft = $service->createDraft($referrer, [$reserved->id], $creator);

    // paid (through the ledger)
    [, , $paidCommission, $paidPayout] = phase2d2PaidPayout($approver, $creator, $finalizer);

    // reversing
    $reversal = $service->createReversalDraft($paidPayout, $creator, 'uji reservasi.');

    // paid_legacy
    $legacyCommission = phase2d2Commission(phase2d2Application(['referrer_internal_id' => 'LEG-2D2']), $approver, [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now(),
    ]);
    $service->catchUpLegacyAllocations();

    // anomalous
    $anomalousApplication = phase2d2Application(['referrer_internal_id' => 'ANOM-2D2']);
    $anomalousApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $anomalous = phase2d2Commission($anomalousApplication->fresh(), $approver, ['status' => 'pending_approval']);
    phase2d2Allocation($anomalous, ['is_anomalous' => true, 'anomaly_note' => 'sudah ditandai']);

    $service->catchUpLegacyAllocations();

    $states = DB::table('commission_payout_allocations')->pluck('state', 'commission_id');
    $flags = DB::table('commission_payout_allocations')->pluck('is_anomalous', 'commission_id');

    expect($states[$reserved->id])->toBe('reserved')
        ->and($states[$paidCommission->id])->toBe('reversing')
        ->and((int) DB::table('commission_payout_allocations')->where('commission_id', $paidCommission->id)->value('current_payout_item_id'))
        ->toBe((int) $paidPayout->items->first()->id)
        ->and($states[$legacyCommission->id])->toBe('paid_legacy')
        ->and((bool) $flags[$anomalous->id])->toBeTrue()
        ->and($draft->fresh()->status)->toBe('draft')
        ->and($reversal->fresh()->status)->toBe('draft');
});
