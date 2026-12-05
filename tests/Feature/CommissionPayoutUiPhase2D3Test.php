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

function phase2d3Application(array $snapshot = []): Application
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

function phase2d3Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2d3Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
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

function phase2d3Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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
function phase2d3Draft(User $approver, User $creator, ?Referrer $referrer = null, array $commissionAttributes = []): array
{
    $referrer ??= phase2d3Referrer();
    $application = phase2d3Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d3Commission($application->fresh(), $approver, $commissionAttributes);
    phase2d3Allocation($commission);
    $payout = app(CommissionPayoutService::class)->createDraft($referrer, [$commission->id], $creator);

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}

function phase2d3Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

function phase2d3Bank(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'BRI')->firstOrFail();
}

test('detail page enforces permission and all-items visibility, and 404s unknown payouts', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [, $application, , $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.payouts.show', $payout))->assertForbidden();

    $this->actingAs($approver);
    $this->get(route('admin.referrals.payouts.show', 999999))->assertNotFound();

    // Wave-scoped officer outside the application's wave (null) is denied.
    $wave = AdmissionWave::query()->firstOrFail();
    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.show', $payout))->assertForbidden();

    $application->forceFill(['admission_wave_id' => $wave->id])->save();
    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.show', $payout))->assertOk();
});

test('mixed-visibility payout detail is denied as a whole', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();

    $referrer = phase2d3Referrer();
    $visibleApplication = phase2d3Application();
    $visibleApplication->forceFill(['referrer_id' => $referrer->id, 'admission_wave_id' => $wave->id])->save();
    $visible = phase2d3Commission($visibleApplication->fresh(), $approver);
    phase2d3Allocation($visible);

    $hiddenApplication = phase2d3Application(['referrer_internal_id' => '202101002']);
    $hiddenApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $hidden = phase2d3Commission($hiddenApplication->fresh(), $approver);
    phase2d3Allocation($hidden);

    $payout = app(CommissionPayoutService::class)
        ->createDraft($referrer, [$visible->id, $hidden->id], $creator);

    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.show', $payout))->assertForbidden()
        ->assertDontSee($hiddenApplication->registration_number);
});

test('draft detail shows items, totals, and snapshot names', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [, $application, $commission, $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertOk()
        ->assertSee($payout->payout_number)
        ->assertSee($application->registration_number)
        ->assertSee('Budi Santoso')
        ->assertSee('Rp 100.000')
        ->assertSee('Finalisasi Pembayaran')
        ->assertSet('payoutId', $payout->id);
});

test('adding and removing draft items goes through the service', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [$referrer, , $first, $payout] = phase2d3Draft($approver, $creator);

    $secondApplication = phase2d3Application(['referrer_internal_id' => '202101002']);
    $secondApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $second = phase2d3Commission($secondApplication->fresh(), $approver, ['amount' => 50000]);
    phase2d3Allocation($second);

    $otherApplication = phase2d3Application(['referrer_internal_id' => '202101003']);
    $otherReferrer = phase2d3Referrer(['internal_id' => '202101003', 'name' => 'Referer Lain']);
    $otherApplication->forceFill(['referrer_id' => $otherReferrer->id])->save();
    $other = phase2d3Commission($otherApplication->fresh(), $approver);
    phase2d3Allocation($other);

    $this->actingAs($creator);
    $component = Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('eligibleSelectedIds', [$second->id])
        ->call('addSelectedItems')
        ->assertHasNoErrors();

    expect((int) $payout->fresh()->total_amount)->toBe(150000)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $second->id)->value('state'))->toBe('reserved');

    // A commission of another referrer cannot be smuggled in via payload.
    $component->set('eligibleSelectedIds', [$other->id])
        ->call('addSelectedItems')
        ->assertHasErrors('addItems');
    expect((int) DB::table('commission_payouts')->where('id', $payout->id)->value('item_count'))->toBe(2);

    $secondItem = $payout->fresh()->items->firstWhere('commission_id', $second->id);
    $component->call('removeItem', $secondItem->id)
        ->assertHasNoErrors();
    expect((int) $payout->fresh()->total_amount)->toBe(100000)
        ->and($secondItem->fresh()->status)->toBe('released')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $second->id)->value('state'))->toBe('unassigned');
});

test('cancelling a draft from the detail page releases every reservation', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [, , $commission, $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($creator);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('cancelReason', 'Batch dibuat untuk penerima yang salah.')
        ->call('cancelDraft')
        ->assertHasNoErrors()
        ->assertSee('dibatalkan');

    expect($payout->fresh()->status)->toBe('cancelled')
        ->and($payout->fresh()->items->first()->status)->toBe('released')
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned')
        ->and($commission->fresh()->status->value)->toBe('approved');
});

test('cash finalization from the detail page completes the whole ledger chain', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', phase2d3Cash()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->set('note', 'Dibayar tunai di loket.')
        ->call('completePayment')
        ->assertHasNoErrors()
        ->assertSee('berhasil diselesaikan')
        ->assertDontSee('Finalisasi Pembayaran');

    expect($payout->fresh()->status)->toBe('paid')
        ->and($payout->fresh()->items->first()->status)->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('paid')
        ->and($commission->fresh()->paid_by)->toBe($finalizer->id)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('paid')
        ->and($commission->histories()->where('event_type', 'payout_paid')->exists())->toBeTrue();
});

test('transfer finalization requires proof and reference and stores the proof privately', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($finalizer);
    $component = Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', phase2d3Bank()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->call('completePayment')
        ->assertHasErrors('complete');
    expect($payout->fresh()->status)->toBe('draft');

    $component->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('completePayment')
        ->assertHasErrors('complete');
    expect($payout->fresh()->status)->toBe('draft');

    $component->set('reference', 'REF-TRANSFER-9')
        ->call('completePayment')
        ->assertHasNoErrors();

    $payout->refresh();
    expect($payout->status)->toBe('paid')
        ->and($payout->proof_path)->toStartWith('pmb/commission-payouts/')
        ->and(Storage::disk('local')->exists($payout->proof_path))->toBeTrue();

    $this->actingAs($finalizer);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertOk();
});

test('inactive method and future paid date are rejected at finalization', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d3Draft($approver, $creator);

    $inactive = PaymentMethod::create([
        'code' => 'TESTOFF2D3', 'name' => 'Tes Nonaktif', 'account_number' => '123',
        'account_holder' => 'Tes', 'instructions' => null, 'is_active' => false, 'is_cash' => false, 'sort_order' => 98,
    ]);

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', $inactive->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->set('reference', 'REF-X')
        ->set('proof', UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'))
        ->call('completePayment')
        ->assertHasErrors('complete');

    expect($payout->fresh()->status)->toBe('draft');

    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', phase2d3Cash()->id)
        ->set('paidAt', now()->addDay()->format('Y-m-d\TH:i'))
        ->call('completePayment')
        ->assertHasErrors('complete');
    expect($payout->fresh()->status)->toBe('draft');
});

test('maker-checker warning shows and the approver is refused by the service', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($approver);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertSee('Penyelesaian pembayaran harus dilakukan petugas lain')
        ->set('methodId', phase2d3Cash()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->call('completePayment')
        ->assertHasErrors('complete');

    expect($payout->fresh()->status)->toBe('draft');

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertDontSee('Penyelesaian pembayaran harus dilakukan petugas lain')
        ->set('methodId', phase2d3Cash()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->call('completePayment')
        ->assertHasNoErrors();
    expect($payout->fresh()->status)->toBe('paid');
});

test('a failed finalization attempt leaves no unmanaged proof file behind', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    [, , , $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($approver);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', phase2d3Bank()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->set('reference', 'REF-GAGAL')
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('completePayment')
        ->assertHasErrors('complete');

    expect(Storage::disk('local')->files('pmb/commission-payouts/'.$payout->id))->toBeEmpty()
        ->and($payout->fresh()->status)->toBe('draft');
});

test('repeating finalization cannot pay twice', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d3Draft($approver, $creator);

    $this->actingAs($finalizer);
    $component = Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->set('methodId', phase2d3Cash()->id)
        ->set('paidAt', now()->format('Y-m-d\TH:i'))
        ->call('completePayment')
        ->assertHasNoErrors();

    $component->call('completePayment')
        ->assertHasErrors('complete');

    expect($commission->histories()->where('event_type', 'payout_paid')->count())->toBe(1)
        ->and(CommissionPayout::query()->where('status', 'paid')->count())->toBe(1);
});

test('paid payout detail is read-only and keeps snapshot names after master and method renames', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [$referrer, , , $payout] = phase2d3Draft($approver, $creator);

    $service = app(CommissionPayoutService::class);
    $payout = $service->complete($payout, $finalizer, phase2d3Cash()->id, null, null, now()->toDateTimeString(), 'Selesai.');

    $referrer->forceFill(['name' => 'Nama Master Diganti'])->save();
    phase2d3Cash()->forceFill(['name' => 'Metode Diganti Namanya'])->save();

    $this->actingAs($finalizer);
    Livewire::test(PayoutShow::class, ['payout' => $payout])
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Tunai (Cash)')
        ->assertDontSee('Nama Master Diganti')
        ->assertDontSee('Metode Diganti Namanya')
        ->assertDontSee('Finalisasi Pembayaran')
        ->assertDontSee('Batalkan Draft')
        ->assertDontSee('Tambah Item');
});

test('catch-up recreates a missing allocation for an operationally paid commission without a second payout', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , $commission, $payout] = phase2d3Draft($approver, $creator);

    $service = app(CommissionPayoutService::class);
    $service->complete($payout, $finalizer, phase2d3Cash()->id);

    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->delete();

    $service->catchUpLegacyAllocations();

    $allocation = DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->first();
    expect($allocation->state)->toBe('paid')
        ->and((int) $allocation->current_payout_item_id)->toBe((int) $payout->items->first()->id)
        ->and(CommissionPayout::query()->where('payout_number', 'PB-LEGACY-'.$commission->id)->exists())->toBeFalse()
        ->and(CommissionPayout::query()->count())->toBe(1);
});
