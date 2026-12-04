<?php

namespace App\Console\Commands;

use App\Services\SnapshotBackfillService;
use Illuminate\Console\Command;

class BackfillApplicationSnapshots extends Command
{
    protected $signature = 'pmb:backfill-snapshots';

    protected $description = 'Backfill per-application snapshots and payment/document version history from legacy rows';

    public function handle(SnapshotBackfillService $backfill): int
    {
        $this->info('Mulai backfill snapshot aplikasi dan riwayat versi...');

        $backfill->run();

        $this->info('Backfill selesai. Perintah ini aman dijalankan berulang.');
        $this->line('Catatan: data historis yang tidak pernah tersimpan tidak dapat dipulihkan.');

        return self::SUCCESS;
    }
}
