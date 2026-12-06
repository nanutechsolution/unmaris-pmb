<?php

use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionRule;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutService;
use App\Services\CommissionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Paket Komisi Tahap 2: read-only commission detail + timeline built solely
 * from recorded audit history and ledger snapshots.
 */

function commDetailUser(string $role, ?int $studyProgramScopeId = null): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => \App\Enums\UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);

    if ($studyProgramScopeId !== null) {
        $user->dataScopes()->create([
            'scope_type' => UserDataScope::TYPE_STUDY_PROGRAM,
            'scope_id' => $studyProgramScopeId,
        ]);
    } else {
        $user->dataScopes()->updateOrCreate(
            ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
            ['granted_by' => $user->id],
        );
    }

    return $user->fresh();
}

function commDetailRule(int $amount = 100000): ReferralCommissionRule
{
    return ReferralCommissionRule::updateOrCreate(
        [
            'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
            'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        ],
        ['amount' => $amount, 'is_active' => true],
    );
}

function commDetailApplication(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $categoryId = ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id');
    $application->forceFill(array_merge([
        'referrer_name' => 'Nama Snapshot',
        'referral_category_id' => $categoryId,
        'referral_category_name' => 'Alumni',
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => 'NIMSNAP123',
    ], $snapshot))->save();

    return $application->fresh();
}

function commDetailReferrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Nama Master',
        'internal_id' => 'NIMMASTER9',
        'phone' => '089999999999',
        'email' => 'masterbaru@unmaris.ac.id',
        'is_active' => true,
    ], $attributes));
}

function commDetailCommission(Application $application, string $status = 'pending_approval', ?User $approver = null, ?int $amount = null): ReferralCommission
{
    $rule = commDetailRule($amount ?? 100000);

    $commission = new ReferralCommission;
    $commission->forceFill([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'commission_rule_id' => $rule->id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => $application->referral_category_name,
        'amount' => $amount ?? 100000,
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

/** Full service-driven lifecycle: generated → approved → ready → paid → reversed completed. */
function commDetailFullFlow(): array
{
    commDetailRule();
    $approver = commDetailUser('admin_pmb');
    $creator = commDetailUser('admin_pmb');
    $finalizer = commDetailUser('admin_pmb');
    $reverser = commDetailUser('admin_pmb');

    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);

    // Verified applicant payment (as an officer verification would leave it),
    // so generation happens through the real service path with history.
    $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
    $payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'verified',
        'verified_at' => now(),
    ])->save();

    $commissions = app(CommissionService::class);
    $commission = $commissions->generateForApplication($application->fresh());
    $commissions->approve($commission, $approver);
    $commissions->markReadyToPay($commission->fresh(), $approver);

    $payouts = app(CommissionPayoutService::class);
    $draft = $payouts->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $paid = $payouts->complete($draft, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.');
    $reversal = $payouts->createReversalDraft($paid, $creator, 'Salah penerima uji.');
    $payouts->completeReversal($reversal, $reverser, $cash->id, null, null, now()->toDateTimeString(), 'Reversal tunai.');

    return [$commission->fresh(), $paid, $reversal, $approver];
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

test('authorized officer can open the commission detail', function () {
    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);
    $commission = commDetailCommission($application);

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Nama Snapshot')
        ->assertSee('Alumni')
        ->assertSee($application->user->name)
        ->assertSee($application->registration_number ?? 'Belum diajukan')
        ->assertSee('Rp 100.000')
        ->assertSee('Menunggu persetujuan')
        ->assertSee('Langkah Berikutnya');
});

test('users without referrals.manage are forbidden from the detail', function () {
    $commission = commDetailCommission(commDetailApplication());

    $this->actingAs(commDetailUser('rektor'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertForbidden();
});

test('commissions outside the officer scope answer 404', function () {
    $commission = commDetailCommission(commDetailApplication());

    $otherProgram = StudyProgram::query()->where('code', '!=', 'teknik-informatika')->firstOrFail();
    $scoped = commDetailUser('admin_pmb', (int) $otherProgram->id);
    $this->actingAs($scoped);

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertNotFound();

    $this->get(route('admin.referrals.commissions.show', 999999))
        ->assertNotFound();
});

test('snapshot identity is not confused with current master data', function () {
    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);
    $commission = commDetailCommission($application);

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Snapshot Pendaftaran')
        ->assertSee('Master Saat Ini')
        ->assertSee('Nama Snapshot')
        ->assertSee('Nama Master')
        ->assertSee('NIMSNAP123')
        ->assertSee('NIMMASTER9');
});

test('contact details are masked on the detail page', function () {
    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);
    $commission = commDetailCommission($application);

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('0812****90')
        ->assertSee('0899****99')
        ->assertSee('m***@unmaris.ac.id')
        ->assertDontSee('081234567890')
        ->assertDontSee('089999999999')
        ->assertDontSee('masterbaru@unmaris.ac.id');
});

test('historical nominal stays the commission snapshot when the master rule changes', function () {
    $rule = commDetailRule(100000);
    $application = commDetailApplication();
    $commission = commDetailCommission($application);

    $rule->forceFill(['amount' => 150000])->save();

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Nominal Komisi (Snapshot)')
        ->assertSee('Rp 100.000')
        ->assertSee('Aturan master saat ini')
        ->assertSee('Rp 150.000')
        ->assertSee('Nominal aturan master telah berubah sejak komisi terbentuk');
});

test('timeline renders the recorded lifecycle in order', function () {
    [$commission, $paid, $reversal, $approver] = commDetailFullFlow();

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSeeInOrder([
            'Komisi terbentuk',
            'Disetujui',
            'Ditandai siap dibayarkan',
            'Dimasukkan ke draft batch',
            'komisi dibayarkan',
            'Reversal dibuat (draft)',
            'Reversal diselesaikan',
        ])
        ->assertSee($approver->name)
        ->assertSeeInOrder([$paid->payout_number, $reversal->payout_number]);
});

test('timeline does not fabricate events for commissions without recorded history', function () {
    $commission = commDetailCommission(commDetailApplication());

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Belum ada peristiwa tercatat')
        ->assertDontSee('Komisi terbentuk');
});

test('item history shows released, paid, and reversal items with their batches', function () {
    commDetailRule();
    $approver = commDetailUser('admin_pmb');
    $creator = commDetailUser('admin_pmb');
    $finalizer = commDetailUser('admin_pmb');

    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);
    $commission = commDetailCommission($application, 'approved', $approver);

    $payouts = app(CommissionPayoutService::class);
    $firstDraft = $payouts->createDraft($referrer, [$commission->id], $creator);
    $item = $firstDraft->items()->firstOrFail();
    $payouts->removeItem($firstDraft, $item, $creator, 'Item salah batch uji.');

    $secondDraft = $payouts->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $paid = $payouts->complete($secondDraft, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Tunai.');

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee($firstDraft->payout_number)
        ->assertSee($paid->payout_number)
        ->assertSee('Dilepas dari draft')
        ->assertSee('Dimasukkan ke draft batch')
        ->assertSee('Dikeluarkan dari draft batch');
});

test('batch detail links back to the exact commission detail', function () {
    [$commission, $paid] = commDetailFullFlow();

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.payouts.show', $paid))
        ->assertOk()
        ->assertSee(route('admin.referrals.commissions.show', $commission), false);
});

test('applicant workspace link follows the application view policy', function () {
    $application = commDetailApplication();
    $commission = commDetailCommission($application);

    $this->actingAs(commDetailUser('admin_pmb'));
    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee(route('admin.applications.show', $application), false);

    // A referrals.manage holder without applications.view (custom role):
    // the detail stays readable, but the workspace link must disappear.
    $role = \Spatie\Permission\Models\Role::create(['name' => 'komisi_tanpa_view_aplikasi', 'guard_name' => 'web']);
    $role->givePermissionTo('referrals.manage');
    $withoutView = commDetailUser('admin_pmb');
    $withoutView->syncRoles([$role]);
    $this->actingAs($withoutView->fresh());

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertDontSee(route('admin.applications.show', $application), false);
});

test('proof download remains behind the existing payout proof route', function () {
    Storage::fake('local');

    commDetailRule();
    $approver = commDetailUser('admin_pmb');
    $creator = commDetailUser('admin_pmb');
    $finalizer = commDetailUser('admin_pmb');

    $referrer = commDetailReferrer();
    $application = commDetailApplication(['referrer_id' => $referrer->id]);
    $commission = commDetailCommission($application, 'approved', $approver);

    $payouts = app(CommissionPayoutService::class);
    $draft = $payouts->createDraft($referrer, [$commission->id], $creator);
    $transfer = PaymentMethod::query()->where('is_cash', false)->where('is_active', true)->firstOrFail();
    $proof = UploadedFile::fake()->create('bukti-transfer.pdf', 100, 'application/pdf');
    $paid = $payouts->complete($draft, $finalizer, $transfer->id, $proof, 'REF-UJI-1', now()->toDateTimeString(), 'Transfer uji.');

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Unduh Bukti Pembayaran')
        ->assertSee('REF-UJI-1');

    $this->get(route('admin.referrals.payouts.proof', $paid))
        ->assertOk();

    $this->actingAs(commDetailUser('rektor'));
    $this->get(route('admin.referrals.payouts.proof', $paid))
        ->assertForbidden();
});

test('timeline labels referrer change and backfill events in plain language', function () {
    $commission = commDetailCommission(commDetailApplication());

    \App\Models\ReferralCommissionHistory::create([
        'referral_commission_id' => $commission->id,
        'actor_id' => null,
        'actor_name' => 'Sistem (backfill referer)',
        'event_type' => 'referrer_linked_backfill',
        'from_status' => 'pending_approval',
        'to_status' => 'pending_approval',
        'reason' => 'Resolusi identitas NIM/NIP yang sama pada backfill.',
        'meta' => null,
        'created_at' => now(),
    ]);
    \App\Models\ReferralCommissionHistory::create([
        'referral_commission_id' => $commission->id,
        'actor_id' => null,
        'actor_name' => 'Petugas Uji',
        'event_type' => 'referrer_changed',
        'from_status' => 'approved',
        'to_status' => 'pending_approval',
        'reason' => 'Penautan master referer.',
        'meta' => null,
        'created_at' => now(),
    ]);

    $this->actingAs(commDetailUser('admin_pmb'));

    $this->get(route('admin.referrals.commissions.show', $commission))
        ->assertOk()
        ->assertSee('Referrer diubah petugas')
        ->assertSee('Referrer lama ditautkan ke master (backfill)')
        ->assertDontSee('referrer_changed')
        ->assertDontSee('referrer_linked_backfill');
});
