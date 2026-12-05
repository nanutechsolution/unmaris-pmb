<?php

use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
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

function phase2d1Application(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $category = ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->firstOrFail();
    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2d1Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2d1Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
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

function phase2d1Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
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
function phase2d1PaidPayout(User $approver, User $creator, User $finalizer, bool $withProofFile = true): array
{
    $referrer = phase2d1Referrer();
    $application = phase2d1Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d1Commission($application->fresh(), $approver);
    phase2d1Allocation($commission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $payout = $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.');

    if ($withProofFile) {
        $path = 'pmb/commission-payouts/'.$payout->id.'/bukti-uji.pdf';
        Storage::disk('local')->put($path, 'isi-bukti-payout');
        DB::table('commission_payouts')->where('id', $payout->id)->update(['proof_path' => $path]);
        $payout->refresh();
    }

    return [$referrer, $application->fresh(), $commission->fresh(), $payout];
}

function phase2d1WaveScopedFinance(int $waveId, User $grantedBy): User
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

test('proof download succeeds for authorized users and audits the access', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d1PaidPayout($approver, $creator, $finalizer);

    $this->actingAs($finalizer);
    $response = $this->get(route('admin.referrals.payouts.proof', $payout));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain($payout->payout_number);

    $log = \App\Models\ActivityLog::query()
        ->where('action', 'files.payout_proof_downloaded')
        ->latest('id')
        ->first();
    expect($log)->not->toBeNull()
        ->and($log->metadata['payout_number'])->toBe($payout->payout_number);
});

test('proof download returns 404 when the referenced file is missing', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d1PaidPayout($approver, $creator, $finalizer, withProofFile: false);

    DB::table('commission_payouts')->where('id', $payout->id)
        ->update(['proof_path' => 'pmb/commission-payouts/'.$payout->id.'/hilang.pdf']);

    $this->actingAs($finalizer);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertNotFound();
});

test('proof download and index are forbidden without the referrals permission', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, , , $payout] = phase2d1PaidPayout($approver, $creator, $finalizer);

    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertForbidden();
    $this->get(route('admin.referrals.index'))->assertForbidden();
});

test('proof download enforces all-items visibility for wave-scoped officers', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    [, $application, , $payout] = phase2d1PaidPayout($approver, $creator, $finalizer);

    $wave = AdmissionWave::query()->firstOrFail();

    // Fully invisible: the application's wave (null) is outside the scope.
    $outsider = phase2d1WaveScopedFinance($wave->id, $approver);
    $this->actingAs($outsider);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertForbidden();

    // Fully visible once the application sits inside the scoped wave.
    $application->forceFill(['admission_wave_id' => $wave->id])->save();
    $this->actingAs($outsider);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertOk();
});

test('a payout mixing visible and invisible items is denied as a whole', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();

    $referrer = phase2d1Referrer();
    $visibleApplication = phase2d1Application();
    $visibleApplication->forceFill(['referrer_id' => $referrer->id, 'admission_wave_id' => $wave->id])->save();
    $visibleCommission = phase2d1Commission($visibleApplication->fresh(), $approver);
    phase2d1Allocation($visibleCommission);

    $hiddenApplication = phase2d1Application(['referrer_internal_id' => '202101002']);
    $hiddenApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $hiddenCommission = phase2d1Commission($hiddenApplication->fresh(), $approver);
    phase2d1Allocation($hiddenCommission);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$visibleCommission->id, $hiddenCommission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $service->complete($payout, $finalizer, $cash->id);

    $path = 'pmb/commission-payouts/'.$payout->id.'/bukti-campur.pdf';
    Storage::disk('local')->put($path, 'campuran');
    DB::table('commission_payouts')->where('id', $payout->id)->update(['proof_path' => $path]);

    $scoped = phase2d1WaveScopedFinance($wave->id, $approver);
    $this->actingAs($scoped);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertForbidden();

    $this->actingAs($finalizer);
    $this->get(route('admin.referrals.payouts.proof', $payout))->assertOk();
});

test('commission list shows allocation payment labels and no manual pay button', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');

    $referrer = phase2d1Referrer();
    $reservedApplication = phase2d1Application();
    $reservedApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $reserved = phase2d1Commission($reservedApplication->fresh(), $approver);
    phase2d1Allocation($reserved);
    $draft = app(CommissionPayoutService::class)->createDraft($referrer, [$reserved->id], $creator);

    $legacyApplication = phase2d1Application(['referrer_internal_id' => 'LEGACY-UI-1']);
    $legacy = phase2d1Commission($legacyApplication, $approver, [
        'referrer_id' => null,
        'status' => 'paid',
        'paid_by' => $approver->id,
        'paid_at' => now(),
    ]);

    $anomalousApplication = phase2d1Application(['referrer_internal_id' => 'ANOM-UI-1']);
    $anomalousApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $anomalous = phase2d1Commission($anomalousApplication->fresh(), $approver, ['status' => 'pending_approval']);
    phase2d1Allocation($anomalous, ['is_anomalous' => true, 'anomaly_note' => 'uji anomali']);

    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $this->actingAs($approver);
    Livewire::test(ReferralsIndex::class)
        ->assertOk()
        ->assertSee('Dalam batch '.$draft->payout_number)
        ->assertSee('Dibayar manual lama')
        ->assertSee('Anomali')
        ->assertDontSee('wire:click="markPaid', false);

    expect(method_exists(ReferralsIndex::class, 'markPaid'))->toBeFalse();
});

test('commission list filters by referrer, period, and allocation status', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');

    [$referrer, $application, $commission] = phase2d1Eligible($approver);
    $otherApplication = phase2d1Application(['referrer_internal_id' => 'FILTER-LAIN']);
    $otherCommission = phase2d1Commission($otherApplication, $approver, ['referrer_id' => null]);
    phase2d1Allocation($otherCommission);

    app(CommissionPayoutService::class)->createDraft($referrer, [$commission->id], $creator);

    $this->actingAs($approver);
    Livewire::test(ReferralsIndex::class)
        ->assertSet('referrerId', '')
        ->set('referrerId', (string) $referrer->id)
        ->assertSee($application->registration_number)
        ->assertDontSee($otherApplication->registration_number)
        ->set('referrerId', '')
        ->set('allocationStatus', 'reserved')
        ->assertSee($application->registration_number)
        ->assertDontSee($otherApplication->registration_number)
        ->set('allocationStatus', '')
        ->set('periodId', (string) $application->admission_period_id)
        ->assertSee($application->registration_number);
});

test('commission list keeps showing the snapshot name after the master is renamed', function () {
    $approver = makeUser('keuangan');
    $referrer = phase2d1Referrer(['name' => 'Nama Master Baru']);
    $application = phase2d1Application(['referrer_name' => 'Nama Snapshot Lama']);
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d1Commission($application->fresh(), $approver, [
        'referrer_name' => 'Nama Snapshot Lama',
    ]);
    phase2d1Allocation($commission);

    $referrer->forceFill(['name' => 'Nama Master Diganti Lagi'])->save();

    $this->actingAs($approver);
    Livewire::test(ReferralsIndex::class)
        ->assertOk()
        ->assertSee('Nama Snapshot Lama');
});

function phase2d1Eligible(User $approver): array
{
    $referrer = phase2d1Referrer();
    $application = phase2d1Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = phase2d1Commission($application->fresh(), $approver);
    phase2d1Allocation($commission);

    return [$referrer, $application->fresh(), $commission];
}
