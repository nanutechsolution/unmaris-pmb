<?php

use App\Livewire\Admin\Referrals\PayoutShow;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2d4Application(array $snapshot = []): Application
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

function phase2d4Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2d4Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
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

function phase2d4Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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
function phase2d4PaidPayout(User $approver, User $creator, User $finalizer): array
{
    $referrer = phase2d4Referrer();
    $application = phase2d4Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d4Commission($application->fresh(), $approver);
    phase2d4Allocation($commission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $payout = $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Dibayar.');

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}

function phase2d4Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

function phase2d4Bank(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'BRI')->firstOrFail();
}

function phase2d4ScopedFinance(int $waveId, User $grantedBy): User
{
    $user = makeUser('keuangan');
    $user->dataScopes()->delete();
    $user->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $waveId,
        'granted_by' => $grantedBy->id,
    ]);

    return $user->fresh();
}

test('reversal pages enforce permission and all-items visibility', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, $application, , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi uji.');

    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.payouts.show', $reversal))->assertForbidden();

    $wave = AdmissionWave::query()->firstOrFail();
    $scoped = phase2d4ScopedFinance($wave->id, $approver);

    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.show', $reversal))->assertForbidden();

    $application->forceFill(['admission_wave_id' => $wave->id])->save();
    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.show', $reversal))->assertOk();

    // Unauthorized payload manipulation: pointing the component at a payout
    // outside the scoped visibility must be refused by the policy.
    $this->actingAs($scoped);
    $component = Livewire::test(PayoutShow::class, ['payout' => $payout]);
    $application->forceFill(['admission_wave_id' => null])->save();
    $component->set('reversalReason', 'manipulasi');
    $component->call('createReversal');
    // Only the reversal created during setup may exist; the tampered call
    // must not have created another one.
    expect(CommissionPayout::query()->where('kind', 'reversal')->count())->toBe(1);
});

test('valid paid payment can create a reversal draft from its detail page', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $originalBefore = $payout->only(['status', 'total_amount', 'referrer_name_snapshot']);
    $itemBefore = $payout->items->first()->only(['status', 'amount', 'referrer_name_snapshot']);

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertOk()
        ->assertSee('Reversal Pembayaran')
        ->set('reversalReason', 'Pembayaran masuk ke rekening lama yang salah.')
        ->call('createReversal')
        ->assertRedirect(route('admin.referrals.payouts.show', CommissionPayout::query()->where('kind', 'reversal')->firstOrFail()));

    $reversal = CommissionPayout::query()->where('kind', 'reversal')->firstOrFail();

    expect($reversal->status)->toBe('draft')
        ->and($reversal->reverses_payout_id)->toBe($payout->id)
        ->and((int) $reversal->total_amount)->toBe(-(int) $payout->total_amount)
        ->and($reversal->items)->toHaveCount(1)
        ->and($payout->fresh()->only(array_keys($originalBefore)))->toBe($originalBefore)
        ->and($payout->items->first()->fresh()->only(array_keys($itemBefore)))->toBe($itemBefore)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('reversing')
        ->and($commission->fresh()->status->value)->toBe('paid');
});

test('reversal reason is required', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('reversalReason', '')
        ->call('createReversal')
        ->assertHasErrors('reversalReason');

    expect(CommissionPayout::query()->where('kind', 'reversal')->count())->toBe(0);
});

test('draft, cancelled, and reversal payouts cannot be reversed', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $service = app(CommissionPayoutService::class);

    [$referrer, , $commission] = phase2d4Eligible($approver);
    $draft = $service->createDraft($referrer, [$commission->id], $creator);

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $draft])
        ->assertDontSee('Buat Draft Reversal')
        ->set('reversalReason', 'terlalu dini')
        ->call('createReversal')
        ->assertHasErrors('reversal');

    $service->cancelDraft($draft, $creator, 'batalkan');
    Livewire::test(PayoutShow::class, ['payout' => $draft])
        ->set('reversalReason', 'terlalu dini')
        ->call('createReversal')
        ->assertHasErrors('reversal');

    [, , , $paidPayout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $reversal = $service->createReversalDraft($paidPayout, $creator, 'Koreksi.');
    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->set('reversalReason', 'reversal dari reversal')
        ->call('createReversal')
        ->assertHasErrors('reversal');
});

test('a second live reversal is rejected by the UI service call', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $service->createReversalDraft($payout, $creator, 'Pertama.');

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertSee('sudah memiliki reversal')
        ->set('reversalReason', 'Kedua.')
        ->call('createReversal')
        ->assertHasErrors('reversal');

    expect(CommissionPayout::query()->where('kind', 'reversal')->count())->toBe(1);
});

test('cancelling a reversal draft restores the paid allocation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->assertSee('Finalisasi Reversal')
        ->set('reversalCancelReason', 'Dokumen pendukung keliru.')
        ->call('cancelReversal')
        ->assertHasNoErrors()
        ->assertDontSee('Finalisasi Reversal');

    expect($reversal->fresh()->status)->toBe('cancelled')
        ->and($reversal->fresh()->items->first()->status)->toBe('released')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('paid');
});

test('valid reversal finalization restores eligibility and keeps the original intact', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $originalBefore = $payout->only(['status', 'total_amount', 'referrer_name_snapshot']);

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Salah rekening tujuan.');

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->assertOk()
        ->assertSee($payout->payout_number)
        ->set('reversalMethodId', phase2d4Cash()->id)
        ->set('reversalPaidAt', now()->format('Y-m-d\TH:i'))
        ->set('reversalNote', 'Dana dikembalikan tunai.')
        ->call('completeReversal')
        ->assertHasNoErrors();

    expect($reversal->fresh()->status)->toBe('paid')
        ->and($reversal->fresh()->items->first()->status)->toBe('paid')
        ->and($reversal->fresh()->items->first()->reverses_item_id)->toBe($payout->items->first()->id)
        ->and($payout->fresh()->only(array_keys($originalBefore)))->toBe($originalBefore)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned')
        ->and($commission->fresh()->status->value)->toBe('approved')
        ->and($commission->histories()->where('event_type', 'reversal_completed')->exists())->toBeTrue();
});

test('reversal finalization rejects inactive method, missing proof/reference, and future dates', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    $inactive = PaymentMethod::create([
        'code' => 'TESTOFF2D4', 'name' => 'Tes Nonaktif', 'account_number' => '123',
        'account_holder' => 'Tes', 'instructions' => null, 'is_active' => false, 'is_cash' => false, 'sort_order' => 98,
    ]);

    $this->actingAs($finalizer);
    $component = Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->set('reversalMethodId', $inactive->id)
        ->set('reversalPaidAt', now()->format('Y-m-d\TH:i'))
        ->set('reversalReference', 'REF-X')
        ->set('reversalProof', UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'))
        ->call('completeReversal')
        ->assertHasErrors('reversalComplete');
    expect($reversal->fresh()->status)->toBe('draft');

    $component->set('reversalMethodId', phase2d4Bank()->id)
        ->set('reversalProof', null)
        ->call('completeReversal')
        ->assertHasErrors('reversalComplete');

    $component->set('reversalProof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->set('reversalReference', '')
        ->call('completeReversal')
        ->assertHasErrors('reversalComplete');

    $component->set('reversalMethodId', phase2d4Cash()->id)
        ->set('reversalPaidAt', now()->addDay()->format('Y-m-d\TH:i'))
        ->call('completeReversal')
        ->assertHasErrors('reversalComplete');

    expect($reversal->fresh()->status)->toBe('draft')
        ->and(Storage::disk('local')->files('pmb/commission-payouts/'.$reversal->id))->toBeEmpty();
});

test('reversal maker-checker is enforced by the service behind the UI warning', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    $this->actingAs($approver);
    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->assertSee('Anda menyetujui salah satu komisi asal')
        ->set('reversalMethodId', phase2d4Cash()->id)
        ->set('reversalPaidAt', now()->format('Y-m-d\TH:i'))
        ->call('completeReversal')
        ->assertHasErrors('reversalComplete');
    expect($reversal->fresh()->status)->toBe('draft');

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->set('reversalMethodId', phase2d4Cash()->id)
        ->set('reversalPaidAt', now()->format('Y-m-d\TH:i'))
        ->call('completeReversal')
        ->assertHasNoErrors();
    expect($reversal->fresh()->status)->toBe('paid');
});

test('repeating reversal finalization cannot complete twice', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    $this->actingAs($finalizer);
    $component = Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->set('reversalMethodId', phase2d4Cash()->id)
        ->set('reversalPaidAt', now()->format('Y-m-d\TH:i'))
        ->call('completeReversal')
        ->assertHasNoErrors();

    $component->call('completeReversal')
        ->assertHasErrors('reversalComplete');

    expect($commission->histories()->where('event_type', 'reversal_completed')->count())->toBe(1);
});

test('paid and cancelled reversals render read-only with the original relationship intact', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);
    $service = app(CommissionPayoutService::class);

    $cancelled = $service->createReversalDraft($payout, $creator, 'Percobaan.');
    $service->cancelReversalDraft($cancelled, $creator, 'Tidak jadi.');

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $cancelled])
        ->assertOk()
        ->assertSee($payout->payout_number)
        ->assertDontSee('Selesaikan Reversal')
        ->assertDontSee('Batalkan Draft Reversal');

    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi sungguhan.');
    $service->completeReversal($reversal, $finalizer, phase2d4Cash()->id);

    Livewire::test(PayoutShow::class, ['payout' => $reversal])
        ->assertOk()
        ->assertSee($payout->payout_number)
        ->assertSee('Koreksi sungguhan.')
        ->assertDontSee('Selesaikan Reversal')
        ->assertDontSee('Batalkan Draft Reversal');
});

test('reversal snapshots keep the original names after the master is renamed', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , , $payout] = phase2d4PaidPayout($approver, $creator, $finalizer);

    $referrer->forceFill(['name' => 'Nama Master Diganti'])->save();

    $service = app(CommissionPayoutService::class);
    $reversal = $service->createReversalDraft($payout, $creator, 'Koreksi.');

    expect($reversal->referrer_name_snapshot)->toBe('Budi Santoso')
        ->and($reversal->items->first()->referrer_name_snapshot)->toBe('Budi Santoso');
});

function phase2d4Eligible(User $approver): array
{
    $referrer = phase2d4Referrer();
    $application = phase2d4Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d4Commission($application->fresh(), $approver);
    phase2d4Allocation($commission);

    return [$referrer, $application->fresh(), $commission];
}
