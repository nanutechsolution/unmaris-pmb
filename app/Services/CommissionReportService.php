<?php

namespace App\Services;

use App\Models\CommissionPayout;
use App\Models\ReferralCommission;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read-only aggregation service for commission reports (Phase 2E-2).
 *
 * Money aggregates always come from payout ITEMS (the ledger detail);
 * payout headers are cross-checked against item sums and flagged when
 * inconsistent. Allocation classification always comes from
 * CommissionPayoutAllocationReconciler::deriveForCommissions(), never from
 * a reimplementation here. This service performs no writes of any kind.
 */
class CommissionReportService
{
    public function __construct(
        private readonly CommissionPayoutAllocationReconciler $reconciler,
    ) {}

    /**
     * Full report payload for one filter set and one user scope.
     *
     * @param  array{period_id?: ?int, referrer_id?: ?int, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function buildReport(User $user, array $filters = []): array
    {
        $commissionIds = $this->baseCommissionIds($user, $filters);
        $derived = $this->reconciler->deriveForCommissions($commissionIds);
        $rawAmounts = $commissionIds === []
            ? collect()
            : DB::table('referral_commissions')->whereIn('id', $commissionIds)->pluck('amount', 'id');
        $statuses = $commissionIds === []
            ? collect()
            : DB::table('referral_commissions')->whereIn('id', $commissionIds)->pluck('status', 'id');
        $storedAllocations = $commissionIds === []
            ? collect()
            : DB::table('commission_payout_allocations')->whereIn('commission_id', $commissionIds)->get()->keyBy('commission_id');

        return [
            'operational' => $this->operationalSummary($user, $filters, $commissionIds, $derived, $rawAmounts, $statuses, $storedAllocations),
            'ledger' => $this->ledgerSummary($user, $filters),
            'legacy' => $this->legacySummary($commissionIds, $derived, $rawAmounts, $storedAllocations),
            'anomalies' => $this->anomalyList($user, $commissionIds, $derived, $storedAllocations),
            'stored_anomaly_count' => $this->storedAnomalyCount($user, $filters),
            'per_referrer' => $this->perReferrer($user, $filters, $derived, $rawAmounts),
            'per_period' => $this->perPeriod($user, $filters),
        ];
    }

    /**
     * Dashboard metrics with the two scopes kept strictly apart:
     * operational metrics are cohort-scoped to the current admission
     * period, while ledger transaction metrics cover all time by paid_at.
     * Both halves come from buildReport(), so definitions cannot diverge
     * from the report page.
     *
     * @return array{period_id: ?int, operational: array<string, mixed>, ledger: array<string, string>, stored_anomaly_count: int}
     */
    public function dashboardMetrics(User $user, ?int $currentPeriodId): array
    {
        $operationalReport = $this->buildReport($user, [
            'period_id' => $currentPeriodId ?? -1,
        ]);
        $allTimeReport = $this->buildReport($user, []);

        return [
            'period_id' => $currentPeriodId,
            'operational' => $operationalReport['operational'],
            'ledger' => $allTimeReport['ledger'],
            'stored_anomaly_count' => $operationalReport['stored_anomaly_count'],
        ];
    }

    /**
     * Flat summary rows for export, derived from a buildReport() payload so
     * spreadsheet numbers can never diverge from the page.
     *
     * @return array<int, array{metric: string, count: ?int, amount: ?string}>
     */
    public function exportSummaryRows(array $report): array
    {
        $ops = $report['operational'];
        $ledger = $report['ledger'];
        $legacy = $report['legacy']['unattributed_clean'];

        return [
            ['metric' => 'Menunggu Persetujuan', 'count' => $ops['awaiting_approval']['count'], 'amount' => $ops['awaiting_approval']['total']],
            ['metric' => 'Disetujui & Belum Dibayar', 'count' => $ops['approved_unpaid']['count'], 'amount' => $ops['approved_unpaid']['total']],
            ['metric' => 'Siap Dibayarkan (Eligible)', 'count' => $ops['eligible']['count'], 'amount' => $ops['eligible']['total']],
            ['metric' => 'Direservasi dalam Draft (komisi)', 'count' => $ops['reserved']['count'], 'amount' => $ops['reserved_items']['total']],
            ['metric' => 'Sedang Direversal', 'count' => $ops['reversing']['count'], 'amount' => $ops['reversing']['total']],
            ['metric' => 'Cancelled', 'count' => $ops['cancelled']['count'], 'amount' => $ops['cancelled']['total']],
            ['metric' => 'Gross Ledger Normal', 'count' => null, 'amount' => $ledger['gross_normal']],
            ['metric' => 'Gross Ledger Legacy Tersintesis', 'count' => null, 'amount' => $ledger['gross_legacy']],
            ['metric' => 'Total Gross Ledger', 'count' => null, 'amount' => $ledger['gross_total']],
            ['metric' => 'Reversal Ledger', 'count' => null, 'amount' => $ledger['reversal_signed']],
            ['metric' => 'Net Ledger', 'count' => null, 'amount' => $ledger['net']],
            ['metric' => 'Legacy Manual Belum Teratribusi (di luar Net Ledger)', 'count' => $legacy['count'], 'amount' => $legacy['total']],
            ['metric' => 'Anomali (derivasi reconciler)', 'count' => count($report['anomalies']), 'amount' => null],
            ['metric' => 'Anomali Tersimpan pada Allocation', 'count' => $report['stored_anomaly_count'], 'amount' => null],
        ];
    }

    /**
     * Payout-level export rows capped at $limit. Throws when the filtered
     * transaction count exceeds the cap instead of truncating silently.
     *
     * @return array<int, array<string, mixed>>
     */
    public function exportPayoutRows(User $user, array $filters, int $limit): array
    {
        $payouts = $this->transactions($user, $filters, $limit);

        if ($payouts->total() > $limit) {
            throw new \RuntimeException('Jumlah transaksi melebihi batas ekspor ('.$limit.' baris). Persempit filter tanggal atau referer.');
        }

        return $payouts->getCollection()->map(fn ($payout) => [
            'payout_number' => $payout->payout_number,
            'kind' => $payout->kind,
            'referrer_name' => $payout->referrer_name_snapshot,
            'status' => $payout->status,
            'paid_at' => $payout->paid_at?->format('Y-m-d H:i:s'),
            'created_at' => $payout->created_at?->format('Y-m-d H:i:s'),
            'method_name' => $payout->payment_method_name_snapshot ?? $payout->paymentMethod?->name ?? 'Metode tidak tercatat (legacy)',
            'total_header' => (string) $payout->total_amount,
            'computed_total' => (string) $payout->getAttribute('computed_total'),
            'header_mismatch' => (bool) $payout->getAttribute('header_mismatch'),
            'snapshot_mismatch' => (bool) $payout->getAttribute('snapshot_mismatch'),
            'is_legacy' => (bool) $payout->is_legacy,
            'item_count' => (int) $payout->item_count,
            'reverses_payout_number' => $payout->reversesPayout?->payout_number,
        ])->all();
    }

    /**
     * Item-level export rows for the same filtered payout set, capped.
     *
     * @return array<int, array<string, mixed>>
     */
    public function exportItemRows(User $user, array $filters, int $limit): array
    {
        $rows = DB::table('commission_payout_items as i')
            ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
            ->join('referral_commissions as c', 'c.id', '=', 'i.commission_id')
            ->leftJoin('applications as a', 'a.id', '=', 'c.application_id')
            ->whereIn('p.id', $this->visiblePayoutIdsSubquery($user))
            ->when(($filters['kind'] ?? null) !== null && $filters['kind'] !== '', fn ($q) => $q->where('p.kind', $filters['kind']))
            ->when(($filters['status'] ?? null) !== null && $filters['status'] !== '', fn ($q) => $q->where('p.status', $filters['status']))
            ->when(! empty($filters['referrer_id']), fn ($q) => $q->where('i.referrer_id', $filters['referrer_id']))
            ->when(! empty($filters['period_id']), fn ($q) => $q->where('a.admission_period_id', $filters['period_id']))
            ->when(! empty($filters['date_from'] ?? null), function ($q) use ($filters) {
                $q->where(function ($inner) use ($filters) {
                    $inner->whereDate('p.paid_at', '>=', $filters['date_from'])
                        ->orWhere(function ($inner2) use ($filters) {
                            $inner2->whereNull('p.paid_at')->whereDate('p.created_at', '>=', $filters['date_from']);
                        });
                });
            })
            ->when(! empty($filters['date_to'] ?? null), function ($q) use ($filters) {
                $q->where(function ($inner) use ($filters) {
                    $inner->whereDate('p.paid_at', '<=', $filters['date_to'])
                        ->orWhere(function ($inner2) use ($filters) {
                            $inner2->whereNull('p.paid_at')->whereDate('p.created_at', '<=', $filters['date_to']);
                        });
                });
            })
            ->when(! empty($filters['search'] ?? null), function ($q) use ($filters) {
                $term = '%'.strtolower($filters['search']).'%';
                $q->where(function ($inner) use ($term) {
                    $inner->whereRaw('LOWER(p.payout_number) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(p.referrer_name_snapshot) LIKE ?', [$term]);
                });
            })
            ->orderBy('i.id')
            ->limit($limit + 1)
            ->select([
                'i.id as item_id',
                'p.payout_number',
                'p.kind',
                'i.referrer_name_snapshot as referrer_name',
                'a.registration_number',
                'i.amount',
                'i.status as item_status',
                'i.reverses_item_id',
            ])
            ->get();

        if ($rows->count() > $limit) {
            throw new \RuntimeException('Jumlah item melebihi batas ekspor ('.$limit.' baris). Persempit filter tanggal atau referer.');
        }

        return $rows->map(fn ($row) => [
            'payout_number' => $row->payout_number,
            'kind' => $row->kind,
            'referrer_name' => $row->referrer_name,
            'registration_number' => $row->registration_number,
            'amount' => (string) $row->amount,
            'item_status' => $row->item_status,
            'reverses_item_id' => $row->reverses_item_id !== null ? (int) $row->reverses_item_id : null,
        ])->all();
    }

    /**
     * Paginated payout transaction history for the report page.
     */
    public function transactions(User $user, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $payouts = CommissionPayout::query()
            ->whereIn('id', $this->visiblePayoutIdsSubquery($user))
            ->when(($filters['kind'] ?? null) !== null && $filters['kind'] !== '', fn (Builder $q) => $q->where('kind', $filters['kind']))
            ->when(($filters['status'] ?? null) !== null && $filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['referrer_id']), fn (Builder $q) => $q->where('referrer_id', $filters['referrer_id']))
            ->when(! empty($filters['period_id']), fn (Builder $q) => $q->whereHas('items.commission.application', fn (Builder $a) => $a->where('admission_period_id', $filters['period_id'])))
            ->when(! empty($filters['search'] ?? null), function (Builder $q) {
                $term = '%'.strtolower($filters['search']).'%';
                $q->where(function (Builder $inner) use ($term) {
                    $inner->whereRaw('LOWER(payout_number) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(referrer_name_snapshot) LIKE ?', [$term]);
                });
            })
            ->when(! empty($filters['date_from'] ?? null), function (Builder $q) use ($filters) {
                $q->where(function (Builder $inner) use ($filters) {
                    $inner->whereDate('paid_at', '>=', $filters['date_from'])
                        ->orWhere(function (Builder $inner2) use ($filters) {
                            $inner2->whereNull('paid_at')->whereDate('created_at', '>=', $filters['date_from']);
                        });
                });
            })
            ->when(! empty($filters['date_to'] ?? null), function (Builder $q) use ($filters) {
                $q->where(function (Builder $inner) use ($filters) {
                    $inner->whereDate('paid_at', '<=', $filters['date_to'])
                        ->orWhere(function (Builder $inner2) use ($filters) {
                            $inner2->whereNull('paid_at')->whereDate('created_at', '<=', $filters['date_to']);
                        });
                });
            })
            ->with(['referrer', 'paymentMethod', 'reversesPayout'])
            ->latest('id')
            ->paginate($perPage);

        $payoutIds = $payouts->pluck('id')->all();
        if ($payoutIds !== []) {
            $itemRows = DB::table('commission_payout_items')
                ->whereIn('payout_id', $payoutIds)
                ->get(['payout_id', 'amount', 'referrer_name_snapshot']);

            $computedByPayout = [];
            $snapshotMismatchByPayout = [];
            foreach ($payouts as $payout) {
                $computedByPayout[$payout->id] = '0';
                $snapshotMismatchByPayout[$payout->id] = false;
            }
            foreach ($itemRows as $row) {
                $sign = $payouts->firstWhere('id', $row->payout_id)?->kind === 'reversal' ? '-' : '';
                $computedByPayout[$row->payout_id] = bcadd($computedByPayout[$row->payout_id], $sign.(string) $row->amount, 0);
                $payout = $payouts->firstWhere('id', $row->payout_id);
                if ($payout && (string) $row->referrer_name_snapshot !== (string) $payout->referrer_name_snapshot) {
                    $snapshotMismatchByPayout[$row->payout_id] = true;
                }
            }

            foreach ($payouts as $payout) {
                $computed = $computedByPayout[$payout->id] ?? '0';
                $payout->setAttribute('computed_total', $computed);
                $payout->setAttribute('header_mismatch', bccomp($computed, (string) $payout->total_amount, 0) !== 0);
                $payout->setAttribute('snapshot_mismatch', $snapshotMismatchByPayout[$payout->id] ?? false);
            }
        }

        return $payouts;
    }

    private function operationalSummary(User $user, array $filters, array $commissionIds, array $derived, $rawAmounts, $statuses, $storedAllocations): array
    {
        $statusRows = $commissionIds === []
            ? collect()
            : DB::table('referral_commissions')
                ->whereIn('id', $commissionIds)
                ->selectRaw('status, COUNT(*) as c, COALESCE(SUM(amount), 0) as s')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

        $bucket = function (string $status) use ($statusRows): array {
            $row = $statusRows->get($status);

            return ['count' => $row ? (int) $row->c : 0, 'total' => $row ? $this->normIntString($row->s) : '0'];
        };

        $eligible = ['count' => 0, 'total' => '0'];
        $reserved = ['count' => 0, 'total' => '0'];
        $reversing = ['count' => 0, 'total' => '0'];

        $effectiveDraftItems = $this->draftPaymentItemTotals($user, $filters);

        foreach ($derived as $commissionId => $expected) {
            $status = $statuses[$commissionId] ?? null;
            $amount = (string) ($rawAmounts[$commissionId] ?? '0');
            $isApprovedFamily = in_array($status, ['approved', 'ready_to_pay'], true);

            $storedAnomalous = (bool) ($storedAllocations[$commissionId]->is_anomalous ?? false);

            if ($isApprovedFamily && ($expected['state'] ?? null) === 'unassigned' && ! ($expected['is_anomalous'] ?? false) && ! $storedAnomalous) {
                $eligible['count']++;
                $eligible['total'] = bcadd($eligible['total'], $amount, 0);
            }

            if (($expected['state'] ?? null) === 'reserved') {
                $reserved['count']++;
                $reserved['total'] = bcadd($reserved['total'], $amount, 0);
            }

            if (($expected['state'] ?? null) === 'reversing') {
                $reversing['count']++;
                $reversing['total'] = bcadd($reversing['total'], $amount, 0);
            }
        }

        return [
            'awaiting_approval' => $bucket('pending_approval'),
            'approved_unpaid' => [
                'count' => $bucket('approved')['count'] + $bucket('ready_to_pay')['count'],
                'total' => bcadd($bucket('approved')['total'], $bucket('ready_to_pay')['total'], 0),
            ],
            'ready_to_pay' => $bucket('ready_to_pay'),
            'eligible' => $eligible,
            'reserved' => $reserved,
            'reserved_items' => $effectiveDraftItems,
            'reversing' => $reversing,
            'cancelled' => $bucket('cancelled'),
        ];
    }

    private function ledgerSummary(User $user, array $filters): array
    {
        $rows = $this->ledgerItemQuery($user, $filters)
            ->selectRaw('p.kind as kind, p.is_legacy as is_legacy, COALESCE(SUM(i.amount), 0) as total')
            ->groupBy('p.kind', 'p.is_legacy')
            ->get();

        $grossNormal = '0';
        $grossLegacy = '0';
        $reversalAbs = '0';

        foreach ($rows as $row) {
            $amount = $this->normIntString($row->total);
            if ($row->kind === 'payment' && (bool) $row->is_legacy) {
                $grossLegacy = bcadd($grossLegacy, $amount, 0);
            } elseif ($row->kind === 'payment') {
                $grossNormal = bcadd($grossNormal, $amount, 0);
            } elseif ($row->kind === 'reversal') {
                $reversalAbs = bcadd($reversalAbs, $amount, 0);
            }
        }

        $grossTotal = bcadd($grossNormal, $grossLegacy, 0);

        return [
            'gross_normal' => $grossNormal,
            'gross_legacy' => $grossLegacy,
            'gross_total' => $grossTotal,
            'reversal_abs' => $reversalAbs,
            'reversal_signed' => $reversalAbs === '0' ? '0' : '-'.$reversalAbs,
            'net' => bcsub($grossTotal, $reversalAbs, 0),
        ];
    }

    private function legacySummary(array $commissionIds, array $derived, $rawAmounts, $storedAllocations): array
    {
        // Clean unattributed lane only: derived paid_legacy, not anomalous
        // in either derivation or the stored flag, and no referrer.
        // Attributed/anomalous paid_legacy belongs to the anomaly list
        // (see anomalyList), never to a clean total.
        $count = 0;
        $total = '0';
        $meta = $this->commissionMeta($commissionIds);

        foreach ($derived as $commissionId => $expected) {
            if (($expected['state'] ?? null) !== 'paid_legacy' || ($expected['is_anomalous'] ?? false)) {
                continue;
            }
            if ((bool) ($storedAllocations[$commissionId]->is_anomalous ?? false)) {
                continue;
            }
            if (($meta[$commissionId]['referrer_id'] ?? null) !== null) {
                continue;
            }
            $count++;
            $total = bcadd($total, (string) ($rawAmounts[$commissionId] ?? '0'), 0);
        }

        return [
            'unattributed_clean' => ['count' => $count, 'total' => $total],
        ];
    }

    private function anomalyList(User $user, array $commissionIds, array $derived, $storedAllocations): array
    {
        if ($derived === []) {
            return [];
        }

        $meta = $this->commissionMeta($commissionIds);
        $list = [];
        $seen = [];

        foreach ($derived as $commissionId => $expected) {
            $stored = $storedAllocations[$commissionId] ?? null;
            $storedAnomalous = $stored !== null && (bool) $stored->is_anomalous;
            if (! ($expected['is_anomalous'] ?? false) && ! $storedAnomalous) {
                continue;
            }
            $seen[$commissionId] = true;
            $row = $meta[$commissionId] ?? [];
            $list[] = [
                'commission_id' => $commissionId,
                'registration_number' => $row['registration_number'] ?? null,
                'referrer_id' => $row['referrer_id'] ?? null,
                'referrer_name' => $row['referrer_name'] ?? null,
                'amount' => $row['amount'] ?? '0',
                'derived_state' => $expected['state'] ?? null,
                'note' => $expected['anomaly_note'] ?? $stored?->anomaly_note,
            ];
            if (count($list) >= 50) {
                break;
            }
        }

        return $list;
    }

    private function storedAnomalyCount(User $user, array $filters): int
    {
        return ReferralCommission::query()
            ->visibleTo($user)
            ->when(! empty($filters['period_id']), fn (Builder $q) => $q->whereHas('application', fn (Builder $a) => $a->where('admission_period_id', $filters['period_id'])))
            ->when(! empty($filters['referrer_id']), fn (Builder $q) => $q->where('referrer_id', $filters['referrer_id']))
            ->whereHas('payoutAllocation', fn ($q) => $q->where('is_anomalous', true))
            ->count();
    }

    private function perReferrer(User $user, array $filters, array $derived, $rawAmounts): array
    {
        $rows = $this->ledgerItemQuery($user, $filters)
            ->selectRaw('i.referrer_id as referrer_id, p.kind as kind, p.is_legacy as is_legacy, COALESCE(SUM(i.amount), 0) as total, COUNT(*) as c')
            ->groupBy('i.referrer_id', 'p.kind', 'p.is_legacy')
            ->get();

        $latestSnapshots = $this->latestItemSnapshots($user, $filters);

        $anomalyCounts = [];
        $meta = $this->commissionMeta(array_keys($derived));
        foreach ($derived as $commissionId => $expected) {
            if (! ($expected['is_anomalous'] ?? false)) {
                continue;
            }
            $referrerId = $meta[$commissionId]['referrer_id'] ?? null;
            if ($referrerId !== null) {
                $anomalyCounts[$referrerId] = ($anomalyCounts[$referrerId] ?? 0) + 1;
            }
        }

        $grouped = [];
        foreach ($rows as $row) {
            $key = (int) $row->referrer_id;
            $grouped[$key] ??= [
                'referrer_id' => $key,
                'referrer_name' => $latestSnapshots[$key] ?? '-',
                'gross_normal' => '0',
                'gross_legacy' => '0',
                'reversal_abs' => '0',
                'net' => '0',
                'item_count' => 0,
                'anomaly_count' => $anomalyCounts[$key] ?? 0,
            ];
            $amount = $this->normIntString($row->total);
            $grouped[$key]['item_count'] += (int) $row->c;
            if ($row->kind === 'payment' && (bool) $row->is_legacy) {
                $grouped[$key]['gross_legacy'] = bcadd($grouped[$key]['gross_legacy'], $amount, 0);
            } elseif ($row->kind === 'payment') {
                $grouped[$key]['gross_normal'] = bcadd($grouped[$key]['gross_normal'], $amount, 0);
            } elseif ($row->kind === 'reversal') {
                $grouped[$key]['reversal_abs'] = bcadd($grouped[$key]['reversal_abs'], $amount, 0);
            }
        }

        foreach ($grouped as &$group) {
            $group['gross_total'] = bcadd($group['gross_normal'], $group['gross_legacy'], 0);
            $group['net'] = bcsub($group['gross_total'], $group['reversal_abs'], 0);
        }
        unset($group);

        usort($grouped, fn ($a, $b) => bccomp($b['net'], $a['net'], 0));

        return array_values($grouped);
    }

    private function perPeriod(User $user, array $filters): array
    {
        $rows = $this->ledgerItemQuery($user, $filters)
            ->leftJoin('admission_periods as ap', 'ap.id', '=', 'a.admission_period_id')
            ->selectRaw('a.admission_period_id as period_id, ap.name as period_name, p.kind as kind, p.is_legacy as is_legacy, COALESCE(SUM(i.amount), 0) as total, COUNT(*) as c')
            ->groupBy('a.admission_period_id', 'ap.name', 'p.kind', 'p.is_legacy')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row->period_id !== null ? (int) $row->period_id : 0;
            $grouped[$key] ??= [
                'period_id' => $row->period_id !== null ? (int) $row->period_id : null,
                'period_name' => $row->period_name ?? 'Periode Tidak Diketahui',
                'gross_normal' => '0',
                'gross_legacy' => '0',
                'reversal_abs' => '0',
                'net' => '0',
                'item_count' => 0,
            ];
            $amount = $this->normIntString($row->total);
            $grouped[$key]['item_count'] += (int) $row->c;
            if ($row->kind === 'payment' && (bool) $row->is_legacy) {
                $grouped[$key]['gross_legacy'] = bcadd($grouped[$key]['gross_legacy'], $amount, 0);
            } elseif ($row->kind === 'payment') {
                $grouped[$key]['gross_normal'] = bcadd($grouped[$key]['gross_normal'], $amount, 0);
            } elseif ($row->kind === 'reversal') {
                $grouped[$key]['reversal_abs'] = bcadd($grouped[$key]['reversal_abs'], $amount, 0);
            }
        }

        foreach ($grouped as &$group) {
            $group['gross_total'] = bcadd($group['gross_normal'], $group['gross_legacy'], 0);
            $group['net'] = bcsub($group['gross_total'], $group['reversal_abs'], 0);
        }
        unset($group);

        $rowsList = array_values($grouped);
        usort($rowsList, fn ($a, $b) => bccomp($b['net'], $a['net'], 0));

        return $rowsList;
    }

    /**
     * Base item query for ledger aggregates: paid items on paid payouts,
     * restricted to payouts whose every item commission is visible.
     */
    private function ledgerItemQuery(User $user, array $filters): \Illuminate\Database\Query\Builder
    {
        $query = DB::table('commission_payout_items as i')
            ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
            ->join('referral_commissions as c', 'c.id', '=', 'i.commission_id')
            ->leftJoin('applications as a', 'a.id', '=', 'c.application_id')
            ->where('p.status', 'paid')
            ->where('i.status', 'paid')
            ->whereIn('p.id', $this->visiblePayoutIdsSubquery($user));

        if (! empty($filters['referrer_id'])) {
            $query->where('i.referrer_id', $filters['referrer_id']);
        }
        if (! empty($filters['period_id'])) {
            $query->where('a.admission_period_id', $filters['period_id']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('p.paid_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('p.paid_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    private function latestItemSnapshots(User $user, array $filters): array
    {
        $latestIds = $this->ledgerItemQuery($user, $filters)
            ->selectRaw('MAX(i.id) as max_id')
            ->groupBy('i.referrer_id')
            ->pluck('max_id');

        if ($latestIds->isEmpty()) {
            return [];
        }

        return DB::table('commission_payout_items')
            ->whereIn('id', $latestIds->all())
            ->pluck('referrer_name_snapshot', 'referrer_id')
            ->map(fn ($name) => (string) $name)
            ->all();
    }

    private function draftPaymentItemTotals(User $user, array $filters): array
    {
        $row = DB::table('commission_payout_items as i')
            ->join('commission_payouts as p', 'p.id', '=', 'i.payout_id')
            ->join('referral_commissions as c', 'c.id', '=', 'i.commission_id')
            ->leftJoin('applications as a', 'a.id', '=', 'c.application_id')
            ->where('p.kind', 'payment')
            ->where('p.status', 'draft')
            ->where('i.status', 'draft')
            ->whereIn('p.id', $this->visiblePayoutIdsSubquery($user))
            ->when(! empty($filters['referrer_id']), fn ($q) => $q->where('i.referrer_id', $filters['referrer_id']))
            ->when(! empty($filters['period_id']), fn ($q) => $q->where('a.admission_period_id', $filters['period_id']))
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(i.amount), 0) as s')
            ->first();

        return [
            'count' => $row ? (int) $row->c : 0,
            'total' => $row ? $this->normIntString($row->s) : '0',
        ];
    }

    private function visiblePayoutIdsSubquery(User $user): \Illuminate\Database\Query\Builder
    {
        return CommissionPayout::query()
            ->select('commission_payouts.id')
            ->whereHas('items')
            ->whereHas('items.commission', fn (Builder $q) => $q->visibleTo($user))
            ->whereDoesntHave('items', function (Builder $q) use ($user) {
                $q->whereDoesntHave('commission', fn (Builder $c) => $c->visibleTo($user));
            })
            ->getQuery();
    }

    /**
     * @return array<int, int>
     */
    private function baseCommissionIds(User $user, array $filters): array
    {
        return ReferralCommission::query()
            ->visibleTo($user)
            ->when(! empty($filters['referrer_id']), fn (Builder $q) => $q->where('referrer_id', $filters['referrer_id']))
            ->when(! empty($filters['period_id']), fn (Builder $q) => $q->whereHas('application', fn (Builder $a) => $a->where('admission_period_id', $filters['period_id'])))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function commissionMeta(array $commissionIds): array
    {
        if ($commissionIds === []) {
            return [];
        }

        return DB::table('referral_commissions as c')
            ->leftJoin('applications as a', 'a.id', '=', 'c.application_id')
            ->whereIn('c.id', $commissionIds)
            ->select([
                'c.id',
                'c.referrer_id',
                'c.referrer_name',
                'c.amount',
                'a.registration_number',
            ])
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->id => [
                'referrer_id' => $row->referrer_id !== null ? (int) $row->referrer_id : null,
                'referrer_name' => $row->referrer_name,
                'amount' => (string) $row->amount,
                'registration_number' => $row->registration_number,
            ]])
            ->all();
    }

    private function normIntString($value): string
    {
        return bcadd((string) $value, '0', 0);
    }
}
