<?php

namespace App\Console\Commands;

use App\Services\CommissionPayoutAllocationReconciler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcileCommissionAllocations extends Command
{
    protected $signature = 'commissions:reconcile-allocations
        {--write : Tulis perbaikan allocation (default read-only)}';

    protected $description = 'Rekonsiliasi allocation komisi berdasarkan ledger payout.';

    public function handle(CommissionPayoutAllocationReconciler $reconciler): int
    {
        $write = (bool) $this->option('write');
        $startedAt = now();
        $started = microtime(true);

        try {
            $report = $reconciler->reconcile($write);
        } catch (Throwable $e) {
            Log::error('commission.reconciliation_failed', [
                'command' => 'commissions:reconcile-allocations',
                'mode' => $write ? 'write' : 'read_only',
                'started_at' => $startedAt->toDateTimeString(),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'error' => class_basename($e).': '.substr($e->getMessage(), 0, 300),
            ]);
            $this->error('Rekonsiliasi gagal: '.$e->getMessage());

            return self::FAILURE;
        }

        $context = [
            'command' => 'commissions:reconcile-allocations',
            'mode' => $report['mode'],
            'started_at' => $startedAt->toDateTimeString(),
            'finished_at' => now()->toDateTimeString(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'total' => $report['total'],
            'consistent' => $report['consistent'],
            'mismatched' => $report['mismatched'],
            'repaired' => $report['repaired'],
            'anomalous' => $report['anomalous'],
        ];

        if ($report['anomalous'] > 0) {
            Log::warning('commission.reconciliation_completed', $context);
        } else {
            Log::info('commission.reconciliation_completed', $context);
        }

        $this->info(sprintf(
            '[%s] total=%d konsisten=%d berbeda=%d diperbaiki=%d anomalus=%d',
            $report['mode'],
            $report['total'],
            $report['consistent'],
            $report['mismatched'],
            $report['repaired'],
            $report['anomalous'],
        ));

        foreach ($report['details'] as $detail) {
            $this->warn(sprintf(
                'komisi %d hilang=%s diharapkan=%s aktual=%s catatan=%s',
                $detail['commission_id'],
                $detail['missing'] ? 'ya' : 'tidak',
                json_encode($detail['expected']),
                json_encode($detail['actual']),
                $detail['expected']['anomaly_note'] ?? '-',
            ));
        }

        return $report['anomalous'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
