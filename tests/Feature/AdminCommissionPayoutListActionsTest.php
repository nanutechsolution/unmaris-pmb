<?php

use App\Models\AdmissionPath;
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

/*
 * Batch list actions: every visible batch must offer a clear way into its
 * detail page (where finalize/cancel/reversal actions live), on desktop and
 * mobile markup alike. No new actions are invented here — “Lihat Detail”
 * is the only universal entry, reversal stays conditional as before.
 */

function plaUser(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => \App\Enums\UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );

    return $user->fresh();
}

function plaDraftPayout(): array
{
    $approver = plaUser('admin_pmb');
    $creator = plaUser('admin_pmb');

    $referrer = Referrer::create([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ]);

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
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $referrer->referral_category_id,
        'referral_category_name' => 'Mahasiswa Aktif',
    ])->save();

    $commission = new ReferralCommission;
    $commission->forceFill([
        'application_id' => $application->id,
        'referrer_id' => $referrer->id,
        'admission_path_id' => $application->admission_path_id,
        'referral_category_id' => $referrer->referral_category_id,
        'referrer_name' => 'Budi Santoso',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 150000,
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);
    $commission->save();

    CommissionPayoutAllocation::create([
        'commission_id' => $commission->id,
        'current_payout_item_id' => null,
        'pending_reversal_item_id' => null,
        'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
        'is_anomalous' => false,
        'anomaly_note' => null,
    ]);

    $payout = app(CommissionPayoutService::class)->createDraft($referrer, [$commission->id], $creator);

    return [$payout->fresh(), $approver, $creator];
}

function plaPaidPayout(): CommissionPayout
{
    [$payout, $approver, $creator] = plaDraftPayout();
    $finalizer = plaUser('admin_pmb');
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    return app(CommissionPayoutService::class)->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.');
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

test('super admin sees a clear detail action for a draft batch on desktop and mobile', function () {
    [$payout] = plaDraftPayout();

    $this->actingAs(makeUser('admin'));

    $response = $this->get(route('admin.referrals.payouts'))
        ->assertOk()
        ->assertSee($payout->payout_number)
        ->assertSee('Lihat Detail');

    // Desktop number link + desktop action + mobile number link + mobile action.
    expect(substr_count($response->getContent(), route('admin.referrals.payouts.show', $payout)))->toBeGreaterThanOrEqual(4);

    // The action actually opens the manageable detail page.
    $this->get(route('admin.referrals.payouts.show', $payout))->assertOk();
});

test('actions follow batch status and kind without inventing unsupported actions', function () {
    [$draft] = plaDraftPayout();
    $paid = plaPaidPayout();
    $creator = plaUser('admin_pmb');

    $this->actingAs(plaUser('admin_pmb'));

    // Payment tab: draft and paid batches both offer detail; only the paid
    // payment batch additionally offers the reversal entry.
    $response = $this->get(route('admin.referrals.payouts'))->assertOk();
    expect(substr_count($response->getContent(), 'Lihat Detail'))->toBeGreaterThanOrEqual(4)
        ->and(substr_count($response->getContent(), 'Buat Reversal'))->toBe(2); // desktop + mobile

    $reversal = app(CommissionPayoutService::class)->createReversalDraft($paid, $creator, 'Koreksi uji.');

    // Reversal tab: the reversal draft is reachable through its own detail.
    $this->get(route('admin.referrals.payouts', ['kindTab' => 'reversal']))
        ->assertOk()
        ->assertSee($reversal->payout_number)
        ->assertSee('Lihat Detail')
        ->assertDontSee('Buat Reversal');

    // A cancelled batch still offers its read-only detail (reason/history).
    app(CommissionPayoutService::class)->cancelDraft($draft, $creator, 'Draft uji dibatalkan.');
    $this->get(route('admin.referrals.payouts', ['status' => 'cancelled']))
        ->assertOk()
        ->assertSee($draft->payout_number)
        ->assertSee('Lihat Detail');
});

test('invalid actions remain rejected by the backend', function () {
    $paid = plaPaidPayout();
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    expect(fn () => app(CommissionPayoutService::class)->complete($paid, plaUser('admin_pmb'), $cash->id))
        ->toThrow(RuntimeException::class, 'Hanya batch draft');
});

test('users without referrals.manage gain no batch list access', function () {
    [$draft] = plaDraftPayout();

    $this->actingAs(plaUser('rektor'));

    $this->get(route('admin.referrals.payouts'))->assertForbidden();
    $this->get(route('admin.referrals.payouts.show', $draft))->assertForbidden();
});
