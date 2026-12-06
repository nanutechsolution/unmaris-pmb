<?php

use App\Enums\Permission;
use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommissionRule;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutService;
use App\Services\CommissionService;

/*
 * Maker-checker policy: authority comes from Role/Permission, not from
 * being a different person than the previous actor. Status guards, double
 * payment prevention, and audit trail recording remain fully enforced.
 */

function mcUser(string|array $roles): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => \App\Enums\UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles(is_array($roles) ? $roles : [$roles]);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );

    return $user->fresh();
}

function mcApplication(Referrer $referrer): Application
{
    ReferralCommissionRule::updateOrCreate(
        [
            'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
            'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        ],
        ['amount' => 100000, 'is_active' => true],
    );

    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $application->forceFill([
        'referrer_id' => $referrer->id,
        'referrer_name' => $referrer->name,
        'referral_category_id' => $referrer->referral_category_id,
        'referral_category_name' => 'Mahasiswa Aktif',
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => $referrer->internal_id,
    ])->save();

    $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
    $payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'verified',
        'verified_at' => now(),
    ])->save();

    return $application->fresh();
}

function mcReferrer(): Referrer
{
    return Referrer::create([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

test('one permitted officer can approve, draft, complete, and reverse the same commission end to end', function () {
    $officer = mcUser('admin_pmb');
    $referrer = mcReferrer();
    $application = mcApplication($referrer);

    $commissions = app(CommissionService::class);
    $payouts = app(CommissionPayoutService::class);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    $commission = $commissions->generateForApplication($application);
    expect($commission)->not->toBeNull();

    // Approve, draft, complete — all by the same permitted officer.
    $commissions->approve($commission, $officer);
    $draft = $payouts->createDraft($referrer, [$commission->id], $officer);
    $paid = $payouts->complete($draft, $officer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.');

    expect($paid->status)->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('paid');

    // Completing the same batch twice is still prevented by the status guard.
    expect(fn () => $payouts->complete($paid, $officer, $cash->id))
        ->toThrow(RuntimeException::class, 'Hanya batch draft');

    // Reversal by the same officer is allowed and restores eligibility.
    $reversal = $payouts->createReversalDraft($paid, $officer, 'Koreksi penerima uji.');
    $completedReversal = $payouts->completeReversal($reversal, $officer, $cash->id, null, null, now()->toDateTimeString(), 'Reversal tunai.');

    expect($completedReversal->status)->toBe('paid')
        ->and($commission->fresh()->status->value)->toBe('approved');

    // Audit trail still records the acting officer on every step.
    $histories = $commission->fresh()->histories;
    expect($histories->where('event_type', 'approved')->first()?->actor_id)->toBe($officer->id)
        ->and($histories->where('event_type', 'payout_paid')->first()?->actor_id)->toBe($officer->id)
        ->and($histories->where('event_type', 'reversal_completed')->first()?->actor_id)->toBe($officer->id);
});

test('status guards still prevent double approval', function () {
    $officer = mcUser('admin_pmb');
    $application = mcApplication(mcReferrer());
    $commission = app(CommissionService::class)->generateForApplication($application);

    app(CommissionService::class)->approve($commission, $officer);

    expect(fn () => app(CommissionService::class)->approve($commission->fresh(), $officer))
        ->toThrow(RuntimeException::class, 'tidak memungkinkan');
});

test('users without referrals.manage remain rejected by the backend', function () {
    $this->actingAs(mcUser('rektor'));

    // Route middleware (permission:referrals.manage) rejects before any
    // component code runs; component-level Gate::authorize is the second layer.
    $this->get(route('admin.referrals.index'))->assertForbidden();
    $this->get(route('admin.referrals.payouts.create'))->assertForbidden();
    $this->get(route('admin.referrals.settings'))->assertForbidden();
});

test('multiple roles union their permissions for one officer', function () {
    $user = mcUser(['verifikator_keuangan', 'verifikator_berkas']);

    expect($user->hasPermission(Permission::PaymentsVerify))->toBeTrue()
        ->and($user->hasPermission(Permission::DocumentsVerify))->toBeTrue()
        ->and($user->hasPermission(Permission::ReferralsManage))->toBeTrue();

    $application = mcApplication(mcReferrer());
    $commission = app(CommissionService::class)->generateForApplication($application);

    $this->actingAs($user);
    $this->get(route('admin.referrals.commissions.show', $commission))->assertOk();
});
