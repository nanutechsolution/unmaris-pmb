<?php

namespace App\Console\Commands;

use App\Services\WilayahService;
use Illuminate\Console\Command;

class WilayahSync extends Command
{
    protected $signature = 'wilayah:sync
        {--source=}';

    protected $description = 'Sinkronisasi data master wilayah Indonesia (provinsi, kabupaten/kota, kecamatan, desa/kelurahan, kode pos)';

    public function handle(WilayahService $wilayah): int
    {
        $source = (string) ($this->option('source') ?: config('pmb.wilayah.source', WilayahService::SOURCE_WILAYAH));

        $result = $wilayah->sync($source);

        $this->info('Sinkronisasi wilayah dari sumber: '.$source);
        $this->table(
            ['Level', 'Jumlah Data'],
            [
                ['Provinsi', $result['provinces']],
                ['Kabupaten / Kota', $result['regencies']],
                ['Kecamatan', $result['districts']],
                ['Desa / Kelurahan', $result['villages']],
            ],
        );

        return self::SUCCESS;
    }
}
