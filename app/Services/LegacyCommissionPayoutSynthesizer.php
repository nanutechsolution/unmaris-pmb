<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Single implementation of legacy payout synthesis, shared by the Phase 2A
 * migration and runtime catch-up (`CommissionPayoutService`).
 *
 * Idempotently synthesizes ledger rows for commissions paid through the
 * former manual flow and guarantees exactly one allocation row per
 * commission. Safe to re-run after an interrupted deployment: existing
 * deterministic payout numbers and allocation rows are reused, never
 * duplicated. Amounts are handled as integer strings and rejected to the
 * anomaly lane when they fall outside the safe signed range.
 */
class LegacyCommissionPayoutSynthesizer
{
    /**
     * @return array{payouts_synthesized: int, paid_legacy: int, anomalies: int, allocations_created: int, allocations_updated: int}
     */
    public function run(): array
    {
        return DB::transaction(function () {
            $report = [
                'payouts_synthesized' => 0,
                'paid_legacy' => 0,
                'anomalies' => 0,
                'allocations_created' => 0,
                'allocations_updated' => 0,
            ];

            $commissions = DB::table('referral_commissions')->orderBy('id')->get();

            foreach ($commissions as $commission) {
                if ($commission->status !== 'paid') {
                    // Only backfill a missing allocation. An existing row may
                    // already carry operational state (reserved/reversing/
                    // anomalous) from the payout ledger and must never be
                    // reset by a legacy catch-up run.
                    $exists = DB::table('commission_payout_allocations')
                        ->where('commission_id', $commission->id)
                        ->exists();
                    if (! $exists) {
                        $this->upsertAllocation($commission->id, 'unassigned', null, null, false, null, $report);
                    }

                    continue;
                }

                $amount = (string) $commission->amount;
                $amountIsSafe = bccomp($amount, '0', 0) > 0
                    && bccomp($amount, (string) PHP_INT_MAX, 0) <= 0;

                // A commission already paid through the payout ledger must
                // never be synthesized a second time, and its operational
                // allocation (paid/reversing) must never be overwritten by
                // a catch-up run. Only fill a missing allocation.
                $existingPaidItem = DB::table('commission_payout_items as i')
                    ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
                    ->where('i.commission_id', $commission->id)
                    ->where('p.kind', 'payment')
                    ->where('p.status', 'paid')
                    ->where('i.status', 'paid')
                    ->orderByDesc('i.id')
                    ->select(['i.id as item_id'])
                    ->first();
                if ($existingPaidItem) {
                    $hasAllocation = DB::table('commission_payout_allocations')
                        ->where('commission_id', $commission->id)
                        ->exists();
                    if (! $hasAllocation) {
                        $this->upsertAllocation($commission->id, 'paid', (int) $existingPaidItem->item_id, null, false, null, $report);
                    }

                    continue;
                }

                if ($commission->referrer_id === null) {
                    $this->upsertAllocation(
                        $commission->id,
                        'paid_legacy',
                        null,
                        null,
                        ! $amountIsSafe,
                        $amountIsSafe
                            ? 'Pembayaran manual lama tanpa referer terpetakan; belum dapat direkonstruksi sebagai payout.'
                            : 'Pembayaran manual lama tanpa referer terpetakan dan nominal di luar rentang integer aman.',
                        $report,
                    );

                    continue;
                }

                if (! $amountIsSafe) {
                    $this->upsertAllocation(
                        $commission->id,
                        'paid_legacy',
                        null,
                        null,
                        true,
                        'Nominal legacy di luar rentang integer aman; sintesis payout ditolak.',
                        $report,
                    );

                    continue;
                }

                $stamp = $commission->paid_at ?? $commission->updated_at ?? now()->toDateTimeString();
                $payoutNumber = 'PB-LEGACY-'.$commission->id;

                $payout = DB::table('commission_payouts')
                    ->where('payout_number', $payoutNumber)
                    ->first();

                if (! $payout) {
                    $payoutId = DB::table('commission_payouts')->insertGetId([
                        'payout_number' => $payoutNumber,
                        'referrer_id' => $commission->referrer_id,
                        'referrer_name_snapshot' => $commission->referrer_name,
                        'kind' => 'payment',
                        'reverses_payout_id' => null,
                        'status' => 'paid',
                        'payment_method_id' => null,
                        'payment_method_name_snapshot' => null,
                        'total_amount' => $amount,
                        'item_count' => 1,
                        'is_legacy' => true,
                        'paid_at' => $commission->paid_at,
                        'paid_by' => $commission->paid_by,
                        'transaction_reference' => null,
                        'proof_path' => null,
                        'paid_note' => $commission->paid_note,
                        'correction_reason' => null,
                        'created_by' => $commission->paid_by,
                        'cancelled_by' => null,
                        'cancelled_at' => null,
                        'cancellation_reason' => null,
                        'created_at' => $stamp,
                        'updated_at' => $stamp,
                    ]);
                    $report['payouts_synthesized']++;
                } else {
                    $payoutId = $payout->id;
                }

                $item = DB::table('commission_payout_items')
                    ->where('payout_id', $payoutId)
                    ->where('commission_id', $commission->id)
                    ->first();

                if (! $item) {
                    $itemId = DB::table('commission_payout_items')->insertGetId([
                        'payout_id' => $payoutId,
                        'commission_id' => $commission->id,
                        'referrer_id' => $commission->referrer_id,
                        'referrer_name_snapshot' => $commission->referrer_name,
                        'payout_kind' => 'payment',
                        'amount' => $amount,
                        'previous_commission_status' => null,
                        'status' => 'paid',
                        'reverses_item_id' => null,
                        'created_at' => $stamp,
                        'updated_at' => $stamp,
                    ]);
                } else {
                    $itemId = $item->id;
                }

                $this->upsertAllocation($commission->id, 'paid', $itemId, null, false, null, $report);
            }

            $report['paid_legacy'] = DB::table('commission_payout_allocations')
                ->where('state', 'paid_legacy')->count();
            $report['anomalies'] = DB::table('commission_payout_allocations')
                ->where('is_anomalous', true)->count();

            return $report;
        });
    }

    /**
     * @param  array{payouts_synthesized: int, paid_legacy: int, anomalies: int, allocations_created: int, allocations_updated: int}  $report
     */
    private function upsertAllocation(
        int $commissionId,
        string $state,
        ?int $currentItemId,
        ?int $pendingItemId,
        bool $isAnomalous,
        ?string $anomalyNote,
        array &$report,
    ): bool {
        $existing = DB::table('commission_payout_allocations')
            ->where('commission_id', $commissionId)
            ->first();

        $values = [
            'state' => $state,
            'current_payout_item_id' => $currentItemId,
            'pending_reversal_item_id' => $pendingItemId,
            'is_anomalous' => $isAnomalous,
            'anomaly_note' => $anomalyNote,
            'updated_at' => now(),
        ];

        if (! $existing) {
            DB::table('commission_payout_allocations')->insert($values + [
                'commission_id' => $commissionId,
                'created_at' => now(),
            ]);
            $report['allocations_created']++;

            return true;
        }

        $changed = $existing->state !== $values['state']
            || (int) ($existing->current_payout_item_id ?? 0) !== (int) ($values['current_payout_item_id'] ?? 0)
            || (int) ($existing->pending_reversal_item_id ?? 0) !== (int) ($values['pending_reversal_item_id'] ?? 0)
            || (bool) $existing->is_anomalous !== $values['is_anomalous']
            || ($existing->anomaly_note ?? null) !== $values['anomaly_note'];

        if ($changed) {
            DB::table('commission_payout_allocations')
                ->where('commission_id', $commissionId)
                ->update($values);
            $report['allocations_updated']++;
        }

        return $changed;
    }
}
