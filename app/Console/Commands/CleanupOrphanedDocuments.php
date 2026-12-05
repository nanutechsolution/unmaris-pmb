<?php

namespace App\Console\Commands;

use App\Services\DocumentService;
use Illuminate\Console\Command;

class CleanupOrphanedDocuments extends Command
{
    protected $signature = 'pmb:documents:cleanup-orphans
        {--dry-run : Hanya tampilkan berkas yang akan dihapus}
        {--older-than=24 : Umur minimal berkas dalam jam sebelum dianggap yatim}';

    protected $description = 'Hapus berkas dokumen PMB yang tidak lagi direferensikan database.';

    public function handle(DocumentService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $olderThan = max(0, (int) $this->option('older-than'));

        $result = $service->cleanupOrphanedFiles($dryRun, $olderThan);

        foreach ($result['files'] as $file) {
            $this->line(($dryRun ? '[dry-run] ' : '[hapus] ').$file);
        }

        $this->info(sprintf(
            '%s%d berkas yatim ditemukan, %d dihapus.',
            $dryRun ? '[dry-run] ' : '',
            $result['orphaned'],
            $result['deleted'],
        ));

        return self::SUCCESS;
    }
}
