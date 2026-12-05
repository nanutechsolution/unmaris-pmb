<?php

namespace App\Services;

use App\Models\CommissionPayoutAllocation;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds allocation projections deterministically from the payout
 * ledger. The ledger (payouts/items) and commission statuses are never
 * written here; only commission_payout_allocations is repaired, and
 * contradictory ledger data is flagged anomalous instead of being
 * silently resolved.
 */
class CommissionPayoutAllocationReconciler
{
    /**
     * @return array{mode: string, total: int, consistent: int, mismatched: int, repaired: int, anomalous: int, details: array<int, array<string, mixed>>}
     */
    public function reconcile(bool $write = false, ?array $commissionIds = null): array
    {
        return $write ? $this->reconcileWrite($commissionIds) : $this->reconcileReadOnly($commissionIds);
    }

    /**
     * Read-only derivation for a set of commissions, using exactly the
     * same algorithm as reconciliation. Never writes allocations or
     * ledger rows; intended for reporting surfaces.
     *
     * @param  array<int, int>  $commissionIds
     * @return array<int, array{state: string, current_payout_item_id: ?int, pending_reversal_item_id: ?int, is_anomalous: bool, anomaly_note: ?string}>
     */
    public function deriveForCommissions(array $commissionIds): array
    {
        $ids = collect($commissionIds)->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->unique()->sort()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return DB::transaction(function () use ($ids) {
            $commissions = DB::table('referral_commissions')
                ->whereIn('id', $ids->all())
                ->orderBy('id')
                ->get();

            $itemsByCommission = $this->loadItemsGrouped($ids->all());
            $itemsById = $this->indexItemsById($itemsByCommission);

            $derived = [];
            foreach ($commissions as $commission) {
                $derived[(int) $commission->id] = $this->derive(
                    $commission,
                    $itemsByCommission->get($commission->id, collect()),
                    $itemsById,
                );
            }

            return $derived;
        });
    }

    private function reconcileReadOnly(?array $commissionIds = null): array
    {
        // One consistent snapshot for the whole read.
        return DB::transaction(function () use ($commissionIds) {
            $commissions = $this->loadCommissions($commissionIds);
            $itemsByCommission = $this->loadItemsGrouped($commissions->pluck('id')->all());
            $itemsById = $this->indexItemsById($itemsByCommission);
            $allocations = CommissionPayoutAllocation::query()
                ->orderBy('commission_id')
                ->get()
                ->keyBy('commission_id');

            $report = $this->blankReport('read_only');
            foreach ($commissions as $commission) {
                $expected = $this->derive($commission, $itemsByCommission->get($commission->id, collect()), $itemsById);
                $actual = $allocations->get($commission->id);
                $this->accumulate($report, $commission, $expected, $actual, false);
            }

            return $report;
        });
    }

    private function reconcileWrite(?array $commissionIds = null): array
    {
        $report = $this->blankReport('write');

        $commissionIds = $commissionIds ?? DB::table('referral_commissions')->orderBy('id')->pluck('id')->all();
        $commissionIds = collect($commissionIds)->map(fn ($id) => (int) $id)->sort()->values()->all();

        foreach (array_chunk($commissionIds, 100) as $chunkIds) {
            DB::transaction(function () use ($chunkIds, &$report) {
                // Lock order mirrors payout operations:
                // commissions (id order) -> allocations (commission_id order).
                $commissions = DB::table('referral_commissions')
                    ->whereIn('id', $chunkIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $allocations = CommissionPayoutAllocation::query()
                    ->whereIn('commission_id', $chunkIds)
                    ->orderBy('commission_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('commission_id');

                $itemsByCommission = $this->loadItemsGrouped($chunkIds);
                $allItemsById = $this->loadAllItemsById();

                foreach ($commissions as $commission) {
                    $expected = $this->derive($commission, $itemsByCommission->get($commission->id, collect()), $allItemsById);
                    $actual = $allocations->get($commission->id);
                    $changed = $this->accumulate($report, $commission, $expected, $actual, true);

                    if ($changed) {
                        $values = [
                            'state' => $expected['state'],
                            'current_payout_item_id' => $expected['current_payout_item_id'],
                            'pending_reversal_item_id' => $expected['pending_reversal_item_id'],
                            'is_anomalous' => $expected['is_anomalous'],
                            'anomaly_note' => $expected['anomaly_note'],
                        ];

                        if ($actual) {
                            $actual->forceFill($values)->save();
                        } else {
                            CommissionPayoutAllocation::query()->create($values + [
                                'commission_id' => $commission->id,
                            ]);
                        }
                    }
                }
            });
        }

        return $report;
    }

    private function blankReport(string $mode): array
    {
        return [
            'mode' => $mode,
            'total' => 0,
            'consistent' => 0,
            'mismatched' => 0,
            'repaired' => 0,
            'anomalous' => 0,
            'details' => [],
        ];
    }

    /**
     * Compares expected vs actual allocation, updates counters, and appends
     * a detail entry when they differ or the expectation is anomalous.
     *
     * @return bool whether the allocation differs from expectation
     */
    private function accumulate(array &$report, object $commission, array $expected, ?CommissionPayoutAllocation $actual, bool $writeMode): bool
    {
        $report['total']++;

        $matches = $actual !== null
            && $actual->state === $expected['state']
            && (int) ($actual->current_payout_item_id ?? 0) === (int) ($expected['current_payout_item_id'] ?? 0)
            && (int) ($actual->pending_reversal_item_id ?? 0) === (int) ($expected['pending_reversal_item_id'] ?? 0)
            && (bool) $actual->is_anomalous === (bool) $expected['is_anomalous'];

        if ($expected['is_anomalous']) {
            $report['anomalous']++;
        }

        if ($matches && ! $expected['is_anomalous']) {
            $report['consistent']++;

            return false;
        }

        if (! $matches) {
            $report['mismatched']++;
            if ($writeMode) {
                $report['repaired']++;
            }
        }

        $report['details'][] = [
            'commission_id' => (int) $commission->id,
            'missing' => $actual === null,
            'expected' => $expected,
            'actual' => $actual ? [
                'state' => $actual->state,
                'current_payout_item_id' => $actual->current_payout_item_id !== null ? (int) $actual->current_payout_item_id : null,
                'pending_reversal_item_id' => $actual->pending_reversal_item_id !== null ? (int) $actual->pending_reversal_item_id : null,
                'is_anomalous' => (bool) $actual->is_anomalous,
            ] : null,
        ];

        return ! $matches;
    }

    private function loadCommissions(?array $commissionIds = null): \Illuminate\Support\Collection
    {
        return DB::table('referral_commissions')
            ->when($commissionIds !== null, fn ($q) => $q->whereIn('id', $commissionIds))
            ->orderBy('id')
            ->get();
    }

    private function loadItemsGrouped(array $commissionIds): \Illuminate\Support\Collection
    {
        if ($commissionIds === []) {
            return collect();
        }

        return DB::table('commission_payout_items as i')
            ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
            ->whereIn('i.commission_id', $commissionIds)
            ->orderBy('i.id')
            ->select([
                'i.id as item_id',
                'i.payout_id',
                'i.commission_id',
                'i.referrer_id',
                'i.referrer_name_snapshot',
                'i.amount',
                'i.status as item_status',
                'i.reverses_item_id',
                'p.kind as payout_kind',
                'p.status as payout_status',
                'p.total_amount as payout_total',
                'p.referrer_name_snapshot as payout_snapshot',
                'p.reverses_payout_id',
                'p.is_legacy as payout_is_legacy',
            ])
            ->get()
            ->groupBy('commission_id');
    }

    private function loadAllItemsById(): array
    {
        $rows = DB::table('commission_payout_items as i')
            ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
            ->select([
                'i.id as item_id',
                'i.payout_id',
                'i.commission_id',
                'i.referrer_id',
                'i.referrer_name_snapshot',
                'i.amount',
                'i.status as item_status',
                'i.reverses_item_id',
                'p.kind as payout_kind',
                'p.status as payout_status',
                'p.total_amount as payout_total',
                'p.referrer_name_snapshot as payout_snapshot',
                'p.reverses_payout_id',
                'p.is_legacy as payout_is_legacy',
            ])
            ->get();

        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row->item_id] = $row;
        }

        return $byId;
    }

    private function indexItemsById($itemsByCommission): array
    {
        $byId = [];
        foreach ($itemsByCommission as $items) {
            foreach ($items as $row) {
                $byId[(int) $row->item_id] = $row;
            }
        }

        return $byId;
    }

    /**
     * Deterministic derivation of the expected allocation for one
     * commission from its ledger items. Item order is ledger id order.
     *
     * @return array{state: string, current_payout_item_id: ?int, pending_reversal_item_id: ?int, is_anomalous: bool, anomaly_note: ?string}
     */
    private function derive(object $commission, $items, array $itemsById): array
    {
        $invalid = [];

        $validCombos = [
            'payment|draft|draft',
            'payment|paid|paid',
            'payment|cancelled|released',
            'reversal|draft|draft',
            'reversal|paid|paid',
            'reversal|cancelled|released',
        ];

        $paidPaymentItems = collect();
        $draftPaymentItems = collect();
        $paidReversalItems = collect();
        $draftReversalItems = collect();

        foreach ($items as $item) {
            $combo = $item->payout_kind.'|'.$item->payout_status.'|'.$item->item_status;
            if (! in_array($combo, $validCombos, true)) {
                $invalid[] = "item {$item->item_id} kombinasi tidak valid ({$combo})";
            }

            if ((string) $item->referrer_name_snapshot !== (string) $item->payout_snapshot) {
                $invalid[] = "item {$item->item_id} snapshot nama berbeda dari header payout {$item->payout_id}";
            }

            if ($item->payout_kind === 'reversal') {
                $target = $itemsById[(int) $item->reverses_item_id] ?? null;
                if ($target === null) {
                    $invalid[] = "item reversal {$item->item_id} menunjuk item asal yang tidak ada";
                } else {
                    if ($target->payout_kind !== 'payment' || $target->payout_status !== 'paid' || $target->item_status !== 'paid') {
                        $invalid[] = "item reversal {$item->item_id} menunjuk item asal yang bukan pembayaran lunas";
                    }
                    if ((int) $target->payout_id !== (int) $item->reverses_payout_id) {
                        $invalid[] = "item reversal {$item->item_id} payout asalnya berbeda dari header reversal";
                    }
                    if (bccomp((string) $item->amount, (string) $target->amount, 0) !== 0) {
                        $invalid[] = "item reversal {$item->item_id} nominalnya berbeda dari item asal";
                    }
                }
            }

            if ($combo === 'payment|paid|paid') {
                $paidPaymentItems->push($item);
            } elseif ($combo === 'payment|draft|draft') {
                $draftPaymentItems->push($item);
            } elseif ($combo === 'reversal|paid|paid') {
                $paidReversalItems->push($item);
            } elseif ($combo === 'reversal|draft|draft') {
                $draftReversalItems->push($item);
            }
        }

        // Header total integrity for paid payouts, checked from item rows.
        $itemsByPayout = $items->groupBy('payout_id');
        foreach ($itemsByPayout as $payoutId => $payoutItems) {
            $first = $payoutItems->first();
            if ($first->payout_status !== 'paid') {
                continue;
            }
            $sum = '0';
            foreach ($payoutItems as $row) {
                if ($row->item_status === 'paid') {
                    $sum = bcadd($sum, (string) $row->amount, 0);
                }
            }
            $expectedTotal = $first->payout_kind === 'reversal' ? '-'.$sum : $sum;
            if (bccomp((string) $first->payout_total, $expectedTotal, 0) !== 0) {
                $invalid[] = "total payout {$payoutId} tidak konsisten dengan jumlah itemnya";
            }
        }

        $reversedItemIds = $paidReversalItems->pluck('reverses_item_id')->map(fn ($id) => (int) $id)->all();
        $effectivePaid = $paidPaymentItems->reject(
            fn ($item) => in_array((int) $item->item_id, $reversedItemIds, true),
        )->values();

        $effectiveIds = $effectivePaid->pluck('item_id')->map(fn ($id) => (int) $id)->all();
        $validPendingReversal = $draftReversalItems->filter(
            fn ($item) => in_array((int) $item->reverses_item_id, $effectiveIds, true),
        )->values();
        $invalidPending = $draftReversalItems->reject(
            fn ($item) => in_array((int) $item->reverses_item_id, $effectiveIds, true),
        );
        foreach ($invalidPending as $item) {
            $invalid[] = "reversal draft {$item->item_id} menunjuk item yang bukan pembayaran efektif berjalan";
        }

        if ($commission->status === 'cancelled' && ($draftPaymentItems->isNotEmpty() || $draftReversalItems->isNotEmpty())) {
            $invalid[] = 'komisi cancelled masih memiliki item draft';
        }

        $anomalous = $invalid !== []
            || $effectivePaid->count() > 1
            || $validPendingReversal->count() > 1
            || $draftPaymentItems->count() > 1;

        $notes = $invalid;
        if ($effectivePaid->count() > 1) {
            $notes[] = 'lebih dari satu pembayaran efektif: item '.implode(',', $effectivePaid->pluck('item_id')->all());
        }
        if ($validPendingReversal->count() > 1) {
            $notes[] = 'lebih dari satu reversal draft aktif terhadap pembayaran efektif';
        }
        if ($draftPaymentItems->count() > 1) {
            $notes[] = 'lebih dari satu item draft pembayaran';
        }

        $paidWithoutLedger = $commission->status === 'paid' && $paidPaymentItems->isEmpty();
        if ($paidWithoutLedger) {
            if ($commission->referrer_id !== null) {
                $anomalous = true;
                $notes[] = 'komisi paid berreferer tetapi tidak memiliki item ledger';
            } elseif (bccomp((string) $commission->amount, '0', 0) <= 0
                || bccomp((string) $commission->amount, (string) PHP_INT_MAX, 0) > 0) {
                $anomalous = true;
                $notes[] = 'nominal legacy di luar rentang integer aman';
            }
        }

        $anomalyNote = $notes === [] ? null : substr(implode('; ', $notes), 0, 500);

        if ($validPendingReversal->count() === 1) {
            $pending = $validPendingReversal->first();

            return [
                'state' => CommissionPayoutAllocation::STATE_REVERSING,
                'current_payout_item_id' => (int) $pending->reverses_item_id,
                'pending_reversal_item_id' => (int) $pending->item_id,
                'is_anomalous' => $anomalous,
                'anomaly_note' => $anomalyNote,
            ];
        }

        if ($effectivePaid->isNotEmpty()) {
            return [
                'state' => CommissionPayoutAllocation::STATE_PAID,
                'current_payout_item_id' => (int) $effectivePaid->last()->item_id,
                'pending_reversal_item_id' => null,
                'is_anomalous' => $anomalous,
                'anomaly_note' => $anomalyNote,
            ];
        }

        if ($draftPaymentItems->isNotEmpty()) {
            return [
                'state' => CommissionPayoutAllocation::STATE_RESERVED,
                'current_payout_item_id' => (int) $draftPaymentItems->first()->item_id,
                'pending_reversal_item_id' => null,
                'is_anomalous' => $anomalous,
                'anomaly_note' => $anomalyNote,
            ];
        }

        if ($paidWithoutLedger) {
            return [
                'state' => CommissionPayoutAllocation::STATE_PAID_LEGACY,
                'current_payout_item_id' => null,
                'pending_reversal_item_id' => null,
                'is_anomalous' => $anomalous,
                'anomaly_note' => $anomalyNote,
            ];
        }

        return [
            'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
            'current_payout_item_id' => null,
            'pending_reversal_item_id' => null,
            'is_anomalous' => $anomalous,
            'anomaly_note' => $anomalyNote,
        ];
    }
}
