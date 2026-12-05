<?php

namespace App\Console\Commands;

use App\Services\CommissionPayoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class CleanupOrphanedPayoutProofs extends Command
{
    protected $signature = 'pmb:payouts:cleanup-orphan-proofs
        {--execute : Eksekusi penghapusan (default dry-run tanpa flag ini)}
        {--older-than=24 : Umur minimal berkas dalam jam sebelum dianggap yatim}';

    protected $description = 'Hapus berkas bukti pembayaran komisi yang tidak lagi direferensikan database.';

    public function handle(CommissionPayoutService $service): int
    {
        $dryRun = ! $this->option('execute');
        $olderThan = max(0, (int) $this->option('older-than'));

        $startedAt = now();
        $started = microtime(true);

        try {
            $result = $service->cleanupOrphanedProofs($dryRun, $olderThan);
        } catch (Throwable $e) {
            Log::error('commission.payout_proof_cleanup_failed', [
                'command' => 'pmb:payouts:cleanup-orphan-proofs',
                'dry_run' => $dryRun,
                'started_at' => $startedAt->toDateTimeString(),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'error' => class_basename($e).': '.substr($e->getMessage(), 0, 300),
            ]);
            $this->error('Cleanup bukti payout gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        Log::info('commission.payout_proof_cleanup_completed', [
            'command' => 'pmb:payouts:cleanup-orphan-proofs',
            'dry_run' => $dryRun,
            'older_than_hours' => $olderThan,
            'started_at' => $startedAt->toDateTimeString(),
            'finished_at' => now()->toDateTimeString(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'orphaned' => $result['orphaned'],
            'deleted' => $result['deleted'],
        ]);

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
