<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Phase 2E-5 scheduled commission operations (see
// docs/COMMISSION_OPERATIONS.md). Reconciliation is read-only here on
// purpose; allocation write mode is only ever invoked deliberately by an
// officer through the reconciliation page or a manual command run.
$sharedCacheStores = ['database', 'redis', 'memcached', 'dynamodb'];
$useOneServer = in_array(config('cache.default'), $sharedCacheStores, true);
$scheduleLog = storage_path('logs/commission-schedule.log');

$reconcile = Schedule::command('commissions:reconcile-allocations')
    ->dailyAt('02:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->appendOutputTo($scheduleLog);
if ($useOneServer) {
    $reconcile->onOneServer();
}

$cleanup = Schedule::command('pmb:payouts:cleanup-orphan-proofs --execute')
    ->dailyAt('03:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping()
    ->appendOutputTo($scheduleLog);
if ($useOneServer) {
    $cleanup->onOneServer();
}
