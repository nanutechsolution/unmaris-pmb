<?php

use App\Enums\PaymentStatus;
use App\Enums\ReferralCommissionStatus;
use App\Livewire\Admin\Referrals\LegacyMapping;
use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\Referrer;
use App\Models\ReferrerLinkReview;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use App\Services\CommissionService;
use App\Services\LegacyReferrerBackfillService;
use App\Services\ReferrerLinkService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase1Category(string $name): ReferralCategory
{
    return ReferralCategory::query()->where('name', $name)->firstOrFail();
}

function phase1StartData(): array
{
    return [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ];
}

function phase1LegacyApplication(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(
        makeCamaba(),
        phase1StartData(),
    );

    $category = phase1Category('Mahasiswa Aktif');

    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => $category->id,
        'referral_category_name' => $category->name,
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase1Referrer(array $attributes = []): Referrer
{
    $category = phase1Category('Mahasiswa Aktif');

    return Referrer::create(array_merge([
        'referral_category_id' => $category->id,
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'phone' => '081234567890',
        'email' => null,
        'is_internal' => true,
        'is_active' => true,
    ], $attributes));
}

function phase1Commission(Application $application, array $attributes = []): ReferralCommission
{
    $category = phase1Category('Mahasiswa Aktif');

    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => $category->id,
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => $category->name,
        'amount' => 100000,
        'status' => ReferralCommissionStatus::PendingApproval->value,
    ], $attributes));
    $commission->save();

    return $commission;
}

function phase1Snapshot(Application $application): array
{
    return $application->only([
        'referrer_name', 'referral_category_id', 'referral_category_name',
        'referrer_identity', 'referrer_internal_id', 'referrer_notes',
    ]);
}

test('backfill merges only identical normalized NIM/NIP within the same category and preserves snapshots', function () {
    $first = phase1LegacyApplication([
        'referrer_name' => 'Budi Santoso',
        'referrer_internal_id' => '202101001',
    ]);
    $second = phase1LegacyApplication([
        'referrer_name' => 'Budi S.',
        'referrer_internal_id' => '2021-01001',
        'referrer_identity' => '089999999999',
    ]);
    $beforeFirst = phase1Snapshot($first);
    $beforeSecond = phase1Snapshot($second);

    $report = app(LegacyReferrerBackfillService::class)->run();

    $first->refresh();
    $second->refresh();

    expect($report['mapped_by_backfill'])->toBe(2)
        ->and($report['referrers_created'])->toBe(1)
        ->and($first->referrer_id)->not->toBeNull()
        ->and($first->referrer_id)->toBe($second->referrer_id)
        ->and(phase1Snapshot($first))->toBe($beforeFirst)
        ->and(phase1Snapshot($second))->toBe($beforeSecond);

    $master = Referrer::query()->findOrFail($first->referrer_id);
    expect($master->referral_category_id)->toBe($first->referral_category_id);
});

test('backfill never merges by name or contact alone and reports ambiguous rows', function () {
    $first = phase1LegacyApplication([
        'referrer_name' => 'Siti Sama',
        'referrer_internal_id' => null,
        'referrer_identity' => '081200000000',
    ]);
    $second = phase1LegacyApplication([
        'referrer_name' => 'Siti Sama',
        'referrer_internal_id' => null,
        'referrer_identity' => '081200000000',
    ]);

    $report = app(LegacyReferrerBackfillService::class)->run();

    expect($first->fresh()->referrer_id)->toBeNull()
        ->and($second->fresh()->referrer_id)->toBeNull()
        ->and(Referrer::query()->count())->toBe(0)
        ->and($report['ambiguous'])->toBe(2)
        ->and($report['still_unmapped'])->toBe(2);
});

test('backfill keeps different NIM/NIP and different categories separate', function () {
    $dosen = phase1Category('Dosen');

    $one = phase1LegacyApplication(['referrer_internal_id' => 'NIM-001']);
    $two = phase1LegacyApplication(['referrer_internal_id' => 'NIM-002']);
    $three = phase1LegacyApplication([
        'referrer_internal_id' => 'NIM-001',
        'referral_category_id' => $dosen->id,
        'referral_category_name' => $dosen->name,
    ]);

    $report = app(LegacyReferrerBackfillService::class)->run();

    $one->refresh();
    $two->refresh();
    $three->refresh();

    expect($report['referrers_created'])->toBe(3)
        ->and($one->referrer_id)->not->toBe($two->referrer_id)
        ->and($one->referrer_id)->not->toBe($three->referrer_id);
});

test('backfill links commissions without changing their snapshot or status', function () {
    $approver = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    $report = app(LegacyReferrerBackfillService::class)->run();

    $commission->refresh();

    expect($report['commissions_linked'])->toBe(1)
        ->and($commission->referrer_id)->toBe($application->fresh()->referrer_id)
        ->and($commission->status)->toBe(ReferralCommissionStatus::Approved)
        ->and($commission->referrer_name)->toBe('Budi Santoso')
        ->and(ReferralCommissionHistory::query()
            ->where('referral_commission_id', $commission->id)
            ->where('event_type', 'referrer_linked_backfill')
            ->exists())->toBeTrue();
});

test('officer mapping preserves the snapshot, writes audit, and invalidates approval on approved commissions', function () {
    $changer = makeUser('keuangan');
    $approver = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $master = phase1Referrer();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);
    $before = phase1Snapshot($application);

    $result = app(ReferrerLinkService::class)->link($application, $master, $changer, ReferrerLinkService::MODE_MAPPING);

    $application->refresh();
    $commission->refresh();

    expect($result['approval_invalidated'])->toBeTrue()
        ->and($application->referrer_id)->toBe($master->id)
        ->and(phase1Snapshot($application))->toBe($before)
        ->and($commission->referrer_id)->toBe($master->id)
        ->and($commission->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($commission->approved_by)->toBeNull()
        ->and($commission->approved_at)->toBeNull()
        ->and($commission->referrer_changed_by)->toBe($changer->id)
        ->and(ReferrerLinkReview::query()
            ->where('application_id', $application->id)
            ->where('actor_id', $changer->id)
            ->where('action', ReferrerLinkReview::ACTION_LINKED)
            ->exists())->toBeTrue()
        ->and(ReferralCommissionHistory::query()
            ->where('referral_commission_id', $commission->id)
            ->where('event_type', 'referrer_changed')
            ->exists())->toBeTrue();
});

test('re-approval after a referrer change must come from a different officer', function () {
    $changer = makeUser('keuangan');
    $approver = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    app(ReferrerLinkService::class)->link($application, phase1Referrer(), $changer);

    expect(fn () => app(CommissionService::class)->approve($commission->fresh(), $changer))
        ->toThrow(RuntimeException::class, 'petugas lain');

    $approved = app(CommissionService::class)->approve($commission->fresh(), $approver);

    expect($approved->status)->toBe(ReferralCommissionStatus::Approved)
        ->and($approved->referrer_changed_by)->toBeNull();
});

test('paid commissions cannot be re-pointed through ordinary mapping', function () {
    $officer = makeUser('keuangan');
    $application = phase1LegacyApplication();
    phase1Commission($application, [
        'status' => ReferralCommissionStatus::Paid->value,
        'paid_by' => $officer->id,
        'paid_at' => now(),
    ]);

    expect(fn () => app(ReferrerLinkService::class)->link($application, phase1Referrer(), $officer))
        ->toThrow(RuntimeException::class, 'sudah dibayarkan');

    expect($application->fresh()->referrer_id)->toBeNull();
});

test('correction to another category refreshes snapshots and amount with full audit', function () {
    $changer = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $changer->id,
        'approved_at' => now(),
    ]);

    $staffCategory = phase1Category('Tenaga Kependidikan / Pegawai');
    $newMaster = phase1Referrer([
        'referral_category_id' => $staffCategory->id,
        'name' => 'Budi Santoso Staf',
        'internal_id' => 'NIP-900',
        'is_internal' => true,
    ]);

    app(ReferrerLinkService::class)->link(
        $application,
        $newMaster,
        $changer,
        ReferrerLinkService::MODE_CORRECTION,
        'Kategori pemberi referensi salah catat.',
    );

    $application->refresh();
    $commission->refresh();

    expect($application->referrer_name)->toBe('Budi Santoso Staf')
        ->and($application->referral_category_id)->toBe($staffCategory->id)
        ->and($commission->referral_category_id)->toBe($staffCategory->id)
        ->and($commission->amount)->toBe(50000)
        ->and($commission->commission_rule_id)->not->toBeNull()
        ->and($commission->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($commission->histories()->where('event_type', 'referrer_changed')->exists())->toBeTrue();
});

test('temporary cancellation can be reopened only by another officer and final cancellation never can', function () {
    $officerA = makeUser('keuangan');
    $officerB = makeUser('keuangan');
    $service = app(CommissionService::class);

    $temporary = phase1Commission(phase1LegacyApplication());
    $service->cancel($temporary, $officerA, 'Salah taut referer.', CommissionService::CANCELLATION_TEMPORARY);

    expect(fn () => $service->reopen($temporary->fresh(), $officerA, 'Sudah dikoreksi.'))
        ->toThrow(RuntimeException::class, 'petugas lain');

    $reopened = $service->reopen($temporary->fresh(), $officerB, 'Sudah dikoreksi.');
    expect($reopened->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($reopened->cancellation_type)->toBeNull();

    $final = phase1Commission(phase1LegacyApplication());
    $service->cancel($final, $officerA, 'Memang tidak berhak.', CommissionService::CANCELLATION_FINAL);

    expect(fn () => $service->reopen($final->fresh(), $officerB, 'Coba buka kembali.'))
        ->toThrow(RuntimeException::class, 'dibatalkan final');
});

test('legacy unlinked snapshots still generate commissions through the existing path', function () {
    $application = phase1LegacyApplication();
    $application->payment->forceFill([
        'status' => PaymentStatus::Verified->value,
        'proof_path' => 'pmb/payments/uji/bukti.pdf',
        'verified_at' => now(),
    ])->save();

    $commission = app(CommissionService::class)->generateForApplication($application->fresh());

    expect($commission)->not->toBeNull()
        ->and($commission->referrer_id)->toBeNull()
        ->and($commission->referrer_name)->toBe('Budi Santoso')
        ->and($application->fresh()->hasReferrer())->toBeTrue();
});

test('mapping page requires referrals permission and records link and skip decisions', function () {
    $officer = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $master = phase1Referrer();
    $before = phase1Snapshot($application);

    $this->actingAs(makeCamaba());
    $this->get(route('admin.referrals.mapping'))->assertForbidden();

    $this->actingAs($officer);
    Livewire::test(LegacyMapping::class)
        ->assertOk()
        ->assertSee($application->registration_number)
        ->call('selectApplication', $application->id)
        ->set('linkReferrerId', $master->id)
        ->call('linkSelected')
        ->assertHasNoErrors();

    $application->refresh();
    expect($application->referrer_id)->toBe($master->id)
        ->and(phase1Snapshot($application))->toBe($before)
        ->and(ReferrerLinkReview::query()->where('application_id', $application->id)->exists())->toBeTrue();

    $second = phase1LegacyApplication(['referrer_internal_id' => 'NIM-LAIN']);
    Livewire::test(LegacyMapping::class)
        ->call('selectApplication', $second->id)
        ->set('skipNote', 'Tidak dapat dipastikan orangnya.')
        ->call('skipSelected')
        ->assertHasNoErrors();

    expect($second->fresh()->referrer_id)->toBeNull()
        ->and(ReferrerLinkReview::query()
            ->where('application_id', $second->id)
            ->where('action', ReferrerLinkReview::ACTION_SKIPPED_UNLINKED)
            ->exists())->toBeTrue();
});

function phase1RecordData(Application $application, array $overrides = []): array
{
    return array_merge([
        'referrer_name' => $application->referrer_name,
        'referral_category_id' => $application->referral_category_id,
        'referrer_identity' => $application->referrer_identity,
        'referrer_internal_id' => $application->referrer_internal_id,
        'referrer_notes' => $application->referrer_notes,
    ], $overrides);
}

// ---------------------------------------------------------------------------
// Targeted integrity fixes (F2/F3/F4/F5/F7/F14) regression tests.
// ---------------------------------------------------------------------------

test('notes-only and contact-only edits preserve an existing master link on approved commissions', function () {
    $actor = makeUser('keuangan');
    $approver = makeUser('keuangan');
    $service = app(ApplicationService::class);

    // Notes-only edit, exact master resolvable.
    $master = phase1Referrer();
    $application = phase1LegacyApplication();
    $application->forceFill(['referrer_id' => $master->id])->save();
    $commission = phase1Commission($application, [
        'referrer_id' => $master->id,
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    $service->recordReferrer($application, phase1RecordData($application, [
        'referrer_notes' => 'Catatan lapangan baru.',
    ]), $actor);

    expect($application->fresh()->referrer_id)->toBe($master->id)
        ->and($commission->fresh()->referrer_id)->toBe($master->id)
        ->and($commission->fresh()->status)->toBe(ReferralCommissionStatus::Approved)
        ->and($commission->fresh()->referrer_name)->toBe('Budi Santoso')
        ->and($commission->histories()->where('event_type', 'referrer_changed')->count())->toBe(0);

    // Contact-only edit, no NIM at all (exact resolution impossible): the
    // previously valid link must still survive untouched.
    $noNimMaster = phase1Referrer(['internal_id' => null, 'name' => 'Sinta Tanpa Nim']);
    $second = phase1LegacyApplication([
        'referrer_name' => 'Sinta Tanpa Nim',
        'referrer_internal_id' => null,
    ]);
    $second->forceFill(['referrer_id' => $noNimMaster->id])->save();
    $secondCommission = phase1Commission($second, [
        'referrer_name' => 'Sinta Tanpa Nim',
        'referrer_id' => $noNimMaster->id,
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    $service->recordReferrer($second, phase1RecordData($second, [
        'referrer_identity' => '089988887777',
    ]), $actor);

    expect($second->fresh()->referrer_id)->toBe($noNimMaster->id)
        ->and($secondCommission->fresh()->referrer_id)->toBe($noNimMaster->id)
        ->and($secondCommission->fresh()->status)->toBe(ReferralCommissionStatus::Approved)
        ->and($secondCommission->histories()->where('event_type', 'referrer_changed')->count())->toBe(0);
});

test('identical re-record that newly links an exact master is audited and invalidates approval', function () {
    $actor = makeUser('keuangan');
    $approver = makeUser('keuangan');
    $master = phase1Referrer();
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'referrer_id' => null,
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    app(ApplicationService::class)->recordReferrer($application, phase1RecordData($application), $actor);

    $commission->refresh();
    $history = $commission->histories()->where('event_type', 'referrer_changed')->first();

    expect($application->fresh()->referrer_id)->toBe($master->id)
        ->and($commission->referrer_id)->toBe($master->id)
        ->and($commission->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($commission->approved_by)->toBeNull()
        ->and($history)->not->toBeNull()
        ->and($history->actor_id)->toBe($actor->id)
        ->and($history->meta['old_referrer_id'])->toBeNull()
        ->and($history->meta['new_referrer_id'])->toBe($master->id)
        ->and($history->meta['approval_invalidated'])->toBeTrue();

    $log = \App\Models\ActivityLog::query()
        ->where('action', 'application.referrer_recorded')
        ->where('application_id', $application->id)
        ->latest('id')
        ->first();
    expect($log?->metadata['referrer_id_before'])->toBeNull()
        ->and($log?->metadata['referrer_id_after'])->toBe($master->id);
});

test('actual recipient change through recordReferrer invalidates approval with history', function () {
    $actor = makeUser('keuangan');
    $approver = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Approved->value,
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);

    app(ApplicationService::class)->recordReferrer($application, phase1RecordData($application, [
        'referrer_name' => 'Ani Baru',
        'referrer_internal_id' => '999888',
    ]), $actor);

    $commission->refresh();
    expect($commission->status)->toBe(ReferralCommissionStatus::PendingApproval)
        ->and($commission->approved_by)->toBeNull()
        ->and($commission->referrer_name)->toBe('Ani Baru')
        ->and($commission->referrer_id)->toBeNull()
        ->and($commission->histories()->where('event_type', 'referrer_changed')->exists())->toBeTrue();
});

test('clearing the referrer permanently blocks reopen, approval, and payment of its commission', function () {
    $officerA = makeUser('keuangan');
    $officerB = makeUser('keuangan');
    $officerC = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application);
    $commissions = app(CommissionService::class);

    app(ApplicationService::class)->clearReferrer($application, $officerA, 'Referer terbukti salah catat.');

    expect($application->fresh()->referrer_name)->toBeNull()
        ->and($commission->fresh()->status)->toBe(ReferralCommissionStatus::Cancelled)
        ->and($commission->fresh()->cancellation_type)->toBe('temporary');

    expect(fn () => $commissions->reopen($commission->fresh(), $officerB, 'Coba pulihkan.'))
        ->toThrow(RuntimeException::class, 'Referer pendaftaran tidak ditemukan');
    expect(fn () => $commissions->approve($commission->fresh(), $officerC))
        ->toThrow(RuntimeException::class);
    expect(fn () => $commissions->markReadyToPay($commission->fresh(), $officerC))
        ->toThrow(RuntimeException::class);
    expect(fn () => $commissions->markPaid($commission->fresh(), $officerC))
        ->toThrow(RuntimeException::class);

    expect($commission->fresh()->status)->toBe(ReferralCommissionStatus::Cancelled);
});

test('ordinary temporary cancellation still reopens and approves when the application referrer is intact', function () {
    $officerA = makeUser('keuangan');
    $officerB = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application);
    $commissions = app(CommissionService::class);

    $commissions->cancel($commission, $officerA, 'Salah aturan sementara.', CommissionService::CANCELLATION_TEMPORARY);
    $reopened = $commissions->reopen($commission->fresh(), $officerB, 'Data referer sudah benar.');

    expect($reopened->status)->toBe(ReferralCommissionStatus::PendingApproval);

    $approved = $commissions->approve($reopened, $officerB);
    expect($approved->status)->toBe(ReferralCommissionStatus::Approved);
});

test('finally cancelled commissions cannot be changed through recordReferrer and stay byte-identical', function () {
    $actor = makeUser('keuangan');
    $master = phase1Referrer();
    $application = phase1LegacyApplication();
    $application->forceFill(['referrer_id' => $master->id])->save();
    $commission = phase1Commission($application, [
        'referrer_id' => $master->id,
        'status' => ReferralCommissionStatus::Cancelled->value,
        'cancellation_type' => 'final',
        'cancelled_by' => $actor->id,
        'cancelled_at' => now(),
        'cancellation_reason' => 'Memang tidak berhak.',
    ]);
    $beforeApplication = phase1Snapshot($application);
    $beforeCommission = $commission->only([
        'referrer_id', 'referral_category_id', 'referrer_name',
        'referral_category_name', 'amount', 'commission_rule_id', 'status', 'cancellation_type',
    ]);

    expect(fn () => app(ApplicationService::class)->recordReferrer($application, phase1RecordData($application, [
        'referrer_name' => 'Nama Diganti',
        'referral_category_id' => phase1Category('Tenaga Kependidikan / Pegawai')->id,
        'referrer_internal_id' => 'NIP-BARU',
    ]), $actor))->toThrow(RuntimeException::class, 'dibatalkan final');

    expect(phase1Snapshot($application->fresh()))->toBe($beforeApplication)
        ->and($commission->fresh()->only(array_keys($beforeCommission)))->toBe($beforeCommission);
});

test('temporarily cancelled commissions still follow the correction path and remain reopenable', function () {
    $canceller = makeUser('keuangan');
    $corrector = makeUser('keuangan');
    $reopener = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Cancelled->value,
        'cancellation_type' => 'temporary',
        'cancelled_by' => $canceller->id,
        'cancelled_at' => now(),
        'cancellation_reason' => 'Salah catat nama.',
    ]);

    app(ApplicationService::class)->recordReferrer($application, phase1RecordData($application, [
        'referrer_name' => 'Budi Santoso Diperbaiki',
    ]), $corrector);

    $commission->refresh();
    expect($commission->status)->toBe(ReferralCommissionStatus::Cancelled)
        ->and($commission->cancellation_type)->toBe('temporary')
        ->and($commission->referrer_name)->toBe('Budi Santoso Diperbaiki');

    $reopened = app(CommissionService::class)->reopen($commission, $reopener, 'Nama sudah dikoreksi.');
    expect($reopened->status)->toBe(ReferralCommissionStatus::PendingApproval);
});

test('paid commissions remain protected from recordReferrer changes', function () {
    $actor = makeUser('keuangan');
    $application = phase1LegacyApplication();
    $commission = phase1Commission($application, [
        'status' => ReferralCommissionStatus::Paid->value,
        'paid_by' => $actor->id,
        'paid_at' => now(),
    ]);
    $before = phase1Snapshot($application);

    expect(fn () => app(ApplicationService::class)->recordReferrer($application, phase1RecordData($application, [
        'referrer_name' => 'Orang Lain',
    ]), $actor))->toThrow(RuntimeException::class, 'sudah dibayarkan');

    expect(phase1Snapshot($application->fresh()))->toBe($before)
        ->and($commission->fresh()->status)->toBe(ReferralCommissionStatus::Paid);
});

test('clearReferrer succeeds on already-cancelled commissions without touching them', function () {
    $actor = makeUser('keuangan');
    $service = app(ApplicationService::class);

    foreach (['temporary', 'final'] as $type) {
        $application = phase1LegacyApplication();
        $commission = phase1Commission($application, [
            'status' => ReferralCommissionStatus::Cancelled->value,
            'cancellation_type' => $type,
            'cancelled_by' => $actor->id,
            'cancelled_at' => now(),
            'cancellation_reason' => 'Sudah dibatalkan sebelumnya.',
        ]);

        $service->clearReferrer($application, $actor, 'Bersihkan snapshot aplikasi.');

        $commission->refresh();
        expect($application->fresh()->referrer_name)->toBeNull()
            ->and($application->fresh()->referrer_id)->toBeNull()
            ->and($commission->status)->toBe(ReferralCommissionStatus::Cancelled)
            ->and($commission->cancellation_type)->toBe($type)
            ->and($commission->referrer_name)->toBe('Budi Santoso')
            ->and($commission->amount)->toBe(100000);
    }
});

test('inactive masters cannot be linked and deactivation never unlinks existing relations', function () {
    $actor = makeUser('keuangan');
    $inactive = phase1Referrer(['internal_id' => 'NIM-NONAKTIF', 'is_active' => false]);
    $application = phase1LegacyApplication(['referrer_internal_id' => 'NIM-NONAKTIF']);

    expect(fn () => app(ReferrerLinkService::class)->link($application, $inactive, $actor))
        ->toThrow(RuntimeException::class, 'nonaktif');
    expect($application->fresh()->referrer_id)->toBeNull();

    $active = phase1Referrer(['internal_id' => 'NIM-AKTIF']);
    $second = phase1LegacyApplication(['referrer_internal_id' => 'NIM-AKTIF']);
    $commission = phase1Commission($second, ['referrer_id' => $active->id]);
    $second->forceFill(['referrer_id' => $active->id])->save();

    $active->forceFill(['is_active' => false])->save();

    expect($second->fresh()->referrer_id)->toBe($active->id)
        ->and($commission->fresh()->referrer_id)->toBe($active->id);
});
