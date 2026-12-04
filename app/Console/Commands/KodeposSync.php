<?php

namespace App\Console\Commands;

use App\Services\WilayahService;
use Illuminate\Console\Command;

class KodeposSync extends Command
{
    protected $signature = 'kodepos:sync
        {--source=}';

    protected $description = 'Sinkronisasi kode pos desa/kelurahan dari data wilayah';

    public function handle(WilayahService $wilayah): int
    {
        $source = (string) ($this->option('source') ?: config('pmb.wilayah.source', WilayahService::SOURCE_WILAYAH));

        $updated = $wilayah->syncPostalCodes($source);

        $this->info("Sinkronisasi kode pos dari sumber {$source}: {$updated} desa diperbarui.");

        return self::SUCCESS;
    }
}
