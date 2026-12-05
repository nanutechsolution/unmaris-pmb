<?php

use App\Models\AdmissionPath;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutAllocationReconciler;
use App\Services\CommissionPayoutService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2e5Application(array $snapshot = []): Application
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

function phase2e5Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2e5Paid(User $approver, User $creator, User $finalizer): ReferralCommission
{
    $referrer = phase2e5Referrer();
    $application = phase2e5Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();

    $commission = new ReferralCommission;
    $commission->forceFill([
        'application_id' => $application->id,
        'referrer_id' => $referrer->id,
        'admission_path_id' => $application->admission_path_id,
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referrer_name' => 'Budi Santoso',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 100000,
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ]);
    $commission->save();
    CommissionPayoutAllocation::create([
        'commission_id' => $commission->id,
        'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
    ]);

    $service = app(CommissionPayoutService::class);
    $payout = $service->createDraft($referrer, [$commission->id], $creator);
    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $service->complete($payout, $finalizer, $cash->id, null, null, now()->toDateTimeString(), 'Dibayar.');

    return $commission->fresh();
}

function phase2e5ScheduledEvent(string $needle)
{
    return collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) ($event->command ?? ''), $needle));
}

test('scheduler registers read-only reconciliation at 02:00 without overlapping', function () {
    $event = phase2e5ScheduledEvent('commissions:reconcile-allocations');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 2 * * *')
        ->and($event->command)->not->toContain('--write')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->timezone)->toBe(config('app.timezone'));
});

test('scheduler registers executing proof cleanup at 03:00 without overlapping', function () {
    $event = phase2e5ScheduledEvent('pmb:payouts:cleanup-orphan-proofs');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 3 * * *')
        ->and($event->command)->toContain('--execute')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->timezone)->toBe(config('app.timezone'));
});

test('onOneServer is only enabled when the cache store is shared', function () {
    $shared = ['database', 'redis', 'memcached', 'dynamodb'];
    $storeIsShared = in_array(config('cache.default'), $shared, true);

    foreach (['commissions:reconcile-allocations', 'pmb:payouts:cleanup-orphan-proofs'] as $needle) {
        $event = phase2e5ScheduledEvent($needle);
        expect($event)->not->toBeNull();
        if (! empty($event->onOneServer)) {
            expect($storeIsShared)->toBeTrue('onOneServer aktif tetapi cache default bukan store bersama');
        }
    }
});

test('scheduled reconciliation command is read-only and leaves allocations unchanged', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $commission = phase2e5Paid($approver, $creator, $finalizer);

    // Corrupt the projection; a read-only run must report but not repair it.
    DB::table('commission_payout_allocations')->where('commission_id', $commission->id)
        ->update(['state' => 'unassigned', 'current_payout_item_id' => null]);

    $exit = Artisan::call('commissions:reconcile-allocations');

    expect($exit)->toBe(0)
        ->and(DB::table('commission_payout_allocations')->where('commission_id', $commission->id)->value('state'))->toBe('unassigned');
    expect(Artisan::output())->toContain('berbeda=1');
});

test('anomalous reconciliation exits with failure and logs counts without personal data', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $commission = phase2e5Paid($approver, $creator, $finalizer);
    $payout = DB::table('commission_payouts')->where('status', 'paid')->first();
    DB::table('commission_payouts')->where('id', $payout->id)->update(['total_amount' => 555555]);

    $records = [];
    \Illuminate\Support\Facades\Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$records) {
        $records[] = $event;
    });

    $exit = Artisan::call('commissions:reconcile-allocations');

    expect($exit)->toBe(1);

    $entry = collect($records)->firstWhere('message', 'commission.reconciliation_completed');
    expect($entry)->not->toBeNull()
        ->and($entry->level)->toBe('warning')
        ->and($entry->context['anomalous'])->toBeGreaterThanOrEqual(1)
        ->and($entry->context['total'])->toBeGreaterThanOrEqual(1);

    $encoded = json_encode($entry->context);
    expect($encoded)->not->toContain($commission->application->user->name)
        ->and(array_keys($entry->context))->toBe([
            'command', 'mode', 'started_at', 'finished_at', 'duration_ms',
            'total', 'consistent', 'mismatched', 'repaired', 'anomalous',
        ]);
});

test('reconciliation failure is logged and surfaced as failure exit code', function () {
    $mock = Mockery::mock(CommissionPayoutAllocationReconciler::class);
    $mock->shouldReceive('reconcile')->once()->andThrow(new RuntimeException('simulated storage failure'));
    $this->app->instance(CommissionPayoutAllocationReconciler::class, $mock);

    $records = [];
    \Illuminate\Support\Facades\Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$records) {
        $records[] = $event;
    });

    $exit = Artisan::call('commissions:reconcile-allocations');

    expect($exit)->toBe(1);
    expect(collect($records)->firstWhere('message', 'commission.reconciliation_failed'))->not->toBeNull();
});

test('cleanup command defaults to dry-run and execute respects references, grace, and directory bounds', function () {
    Storage::fake('local');
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $commission = phase2e5Paid($approver, $creator, $finalizer);
    $payout = DB::table('commission_payouts')->where('status', 'paid')->first();

    $referenced = 'pmb/commission-payouts/'.$payout->id.'/referenced.pdf';
    $orphanOld = 'pmb/commission-payouts/'.$payout->id.'/orphan-old.pdf';
    $orphanRecent = 'pmb/commission-payouts/'.$payout->id.'/orphan-recent.pdf';
    $outside = 'pmb/documents/old-outside.pdf';

    foreach ([$referenced, $orphanOld, $orphanRecent, $outside] as $path) {
        Storage::disk('local')->put($path, 'isi');
    }
    touch(Storage::disk('local')->path($referenced), now()->subDays(3)->timestamp);
    touch(Storage::disk('local')->path($orphanOld), now()->subDays(3)->timestamp);
    touch(Storage::disk('local')->path($outside), now()->subDays(3)->timestamp);
    DB::table('commission_payouts')->where('id', $payout->id)->update(['proof_path' => $referenced]);

    // Manual default: dry-run, nothing deleted.
    expect(Artisan::call('pmb:payouts:cleanup-orphan-proofs'))->toBe(0)
        ->and(Storage::disk('local')->exists($orphanOld))->toBeTrue();

    // Explicit execute with the default 24h grace: only the old orphan goes.
    expect(Artisan::call('pmb:payouts:cleanup-orphan-proofs', ['--execute' => true]))->toBe(0)
        ->and(Storage::disk('local')->exists($orphanOld))->toBeFalse()
        ->and(Storage::disk('local')->exists($referenced))->toBeTrue()
        ->and(Storage::disk('local')->exists($orphanRecent))->toBeTrue()
        ->and(Storage::disk('local')->exists($outside))->toBeTrue();

    // Idempotent: a second execute finds nothing new to delete.
    expect(Artisan::call('pmb:payouts:cleanup-orphan-proofs', ['--execute' => true]))->toBe(0);
    expect($commission->id)->toBeGreaterThan(0);
});

test('reports page loads without running cleanup or reconciliation writes', function () {
    Storage::fake('local');
    Storage::disk('local')->put('pmb/commission-payouts/999/old.pdf', 'x');
    touch(Storage::disk('local')->path('pmb/commission-payouts/999/old.pdf'), now()->subDays(4)->timestamp);

    $this->actingAs(makeUser('keuangan'));
    $this->get(route('admin.referrals.reports'))->assertOk();

    expect(Storage::disk('local')->exists('pmb/commission-payouts/999/old.pdf'))->toBeTrue();
});
