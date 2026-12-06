<?php

use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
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
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutService;
use Livewire\Livewire;

/*
 * Paket Komisi UI Tahap 1: consistent module navigation, truthful status
 * explanations and card destinations. Presentation only — no service,
 * status, permission, or ledger behavior is exercised differently here.
 */

function commUiUser(string $role): User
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

function commUiApplication(): Application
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
    $application->forceFill([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ])->save();

    return $application->fresh();
}

function commUiCommission(Application $application, string $status = 'pending_approval', ?User $approver = null): ReferralCommission
{
    $commission = new ReferralCommission;
    $commission->forceFill([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 100000,
        'status' => $status,
        'approved_by' => $approver?->id,
        'approved_at' => $approver ? now() : null,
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

    return $commission->fresh();
}

function commUiReferrer(): Referrer
{
    return Referrer::create([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ]);
}

/** @return array{0: CommissionPayout, 1: User, 2: User} draft payout, approver, creator */
function commUiDraftPayout(): array
{
    $approver = commUiUser('admin_pmb');
    $creator = commUiUser('admin_pmb');
    $referrer = commUiReferrer();
    $application = commUiApplication();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $commission = commUiCommission($application->fresh(), 'approved', $approver);

    $payout = app(CommissionPayoutService::class)->createDraft($referrer, [$commission->id], $creator);

    return [$payout->fresh(), $approver, $creator];
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

test('commission sub-navigation is consistent on every module page', function () {
    [$payout] = commUiDraftPayout();

    $this->actingAs(commUiUser('admin_pmb'));

    $pages = [
        route('admin.referrals.index'),
        route('admin.referrals.payouts'),
        route('admin.referrals.payouts.create'),
        route('admin.referrals.payouts.show', $payout),
        route('admin.referrals.reports'),
        route('admin.referrals.reconciliation'),
        route('admin.referrals.mapping'),
    ];

    foreach ($pages as $url) {
        $response = $this->get($url)->assertOk();

        $response->assertSee('aria-label="Navigasi modul komisi"', false)
            ->assertSeeInOrder([
                'Daftar Komisi',
                'Batch Pembayaran',
                'Buat Draft',
                'Laporan',
                'Rekonsiliasi',
                'Pengaturan Komisi',
                'Pemetaan Referer Lama',
            ]);

        // Exactly one active item inside the module sub-navigation itself
        // (the admin sidebar independently marks its own current item).
        $html = $response->getContent();
        $navStart = strpos($html, 'Navigasi modul komisi');
        expect($navStart)->not->toBeFalse();
        expect(substr_count(substr($html, $navStart, 2000), 'aria-current="page"'))->toBe(1);
    }
});

test('commission list links onward to batches, draft creation, and reconciliation', function () {
    $this->actingAs(commUiUser('admin_pmb'));

    $this->get(route('admin.referrals.index'))
        ->assertOk()
        ->assertSee(route('admin.referrals.payouts'), false)
        ->assertSee(route('admin.referrals.payouts.create'), false)
        ->assertSee(route('admin.referrals.reconciliation'), false);
});

test('summary cards link to queues matching their counts', function () {
    commUiCommission(commUiApplication());

    $this->actingAs(commUiUser('admin_pmb'));

    $response = $this->get(route('admin.referrals.index'))->assertOk();

    $response
        ->assertSee(route('admin.referrals.index', ['status' => 'pending_approval']), false)
        ->assertSee(route('admin.referrals.index', ['allocationStatus' => 'reserved']), false)
        ->assertSee(route('admin.referrals.index', ['status' => 'paid']), false)
        ->assertSee('Buka antrean persetujuan');

    // The eligible card is a second link to draft creation beyond the subnav.
    expect(substr_count($response->getContent(), route('admin.referrals.payouts.create')))->toBeGreaterThanOrEqual(2);

    // The filtered destinations themselves accept those parameters.
    $this->get(route('admin.referrals.index', ['status' => 'pending_approval']).'#daftar-komisi')
        ->assertOk()
        ->assertSee('Budi Santoso');

    $this->get(route('admin.referrals.index', ['allocationStatus' => 'reserved']))
        ->assertOk();
});

test('approval modal copy matches actual batch eligibility', function () {
    $commission = commUiCommission(commUiApplication());

    $this->actingAs(commUiUser('admin_pmb'));

    Livewire::test(ReferralsIndex::class)
        ->call('openConfirmCommission', $commission->id, 'approve')
        ->assertSee('dapat dimasukkan ke batch pembayaran baik berstatus Disetujui')
        ->assertDontSee('baru dapat dimasukkan ke batch pembayaran setelah ditandai siap dibayarkan')
        ->call('closeConfirm')
        ->call('openConfirmCommission', $commission->id, 'ready')
        ->assertSee('Penandaan ini opsional');
});

test('batch list labels distinguish payment and reversal totals and links batch numbers everywhere', function () {
    [$payout] = commUiDraftPayout();

    $this->actingAs(commUiUser('admin_pmb'));

    $response = $this->get(route('admin.referrals.payouts'))
        ->assertOk()
        ->assertDontSee('Batchlegacy')
        ->assertSee('Batch legacy')
        ->assertDontSee('Draft Reversal');

    // Desktop table link + mobile card link both point at the detail page.
    expect(substr_count($response->getContent(), route('admin.referrals.payouts.show', $payout)))->toBeGreaterThanOrEqual(2);

    $this->get(route('admin.referrals.payouts', ['kindTab' => 'reversal']))
        ->assertOk()
        ->assertSee('Draft Reversal')
        ->assertSee('Lunas Reversal')
        ->assertSee('adalah lawan (kompensasi) dari pembayaran asal');
});

test('reversal detail no longer claims the feature is upcoming', function () {
    [$payout, $approver, $creator] = commUiDraftPayout();
    $finalizer = commUiUser('admin_pmb');
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    $paid = app(CommissionPayoutService::class)->complete(
        $payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.',
    );

    $reversal = app(CommissionPayoutService::class)->createReversalDraft($paid, $creator, 'Salah penerima uji.');

    $this->actingAs(commUiUser('admin_pmb'));

    $this->get(route('admin.referrals.payouts.show', $reversal))
        ->assertOk()
        ->assertSee('transaksi kompensasi terpisah')
        ->assertDontSee('tersedia pada tahap berikutnya');
});

test('module pages remain forbidden without referrals.manage', function () {
    $this->actingAs(commUiUser('rektor'));

    $this->get(route('admin.referrals.index'))->assertForbidden();
    $this->get(route('admin.referrals.payouts'))->assertForbidden();
    $this->get(route('admin.referrals.payouts.create'))->assertForbidden();
});
