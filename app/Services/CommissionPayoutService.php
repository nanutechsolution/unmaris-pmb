<?php

namespace App\Services;

use App\Enums\ReferralCommissionStatus;
use App\Models\CommissionPayout;
use App\Models\CommissionPayoutAllocation;
use App\Models\CommissionPayoutItem;
use App\Models\PaymentMethod;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\Referrer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Core payout-batch service (Phase 2B).
 *
 * This is the ONLY writer of payout ledger rows and allocation states.
 * Every operation runs in one database transaction with a deterministic
 * lock order (payout -> commissions by id -> allocations by commission id
 * -> items by id), writes per-commission history rows in the same
 * transaction, and treats amounts as checked integers (never floats).
 * Reversals and reconciliation are later phases and are intentionally
 * absent here; cancelled drafts are the only way out of a draft batch.
 */
class CommissionPayoutService
{
    /**
     * Commissions of one referrer that may enter a new batch right now.
     * Read-side helper; creation always revalidates under locks.
     */
    public function eligibleCommissionsQuery(int $referrerId): Builder
    {
        return ReferralCommission::query()
            ->where('referrer_id', $referrerId)
            ->whereIn('status', [
                ReferralCommissionStatus::Approved->value,
                ReferralCommissionStatus::ReadyToPay->value,
            ])
            ->join('commission_payout_allocations', 'commission_payout_allocations.commission_id', '=', 'referral_commissions.id')
            ->where('commission_payout_allocations.state', CommissionPayoutAllocation::STATE_UNASSIGNED)
            ->where('commission_payout_allocations.is_anomalous', false)
            ->select('referral_commissions.*');
    }

    /**
     * Run the idempotent legacy catch-up from the Phase 2A migration:
     * synthesizes payouts for already-paid mapped commissions, marks
     * unmapped paid commissions as paid_legacy, and guarantees exactly one
     * allocation per commission. Must have run (with no anomalies left
     * unexplained) before new payout operations are opened.
     *
     * @return array<string, int>
     */
    public function catchUpLegacyAllocations(): array
    {
        return app(LegacyCommissionPayoutSynthesizer::class)->run();
    }

    /**
     * Remove proof files under pmb/commission-payouts that no payout
     * references, mirroring DocumentService::cleanupOrphanedFiles.
     * Referenced files are never touched; files younger than the grace
     * period and files whose metadata cannot be verified are kept.
     *
     * @return array{orphaned: int, deleted: int, files: array<int, string>}
     */
    public function cleanupOrphanedProofs(bool $dryRun = true, int $olderThanHours = 24): array
    {
        $disk = Storage::disk('local');
        $referenced = array_flip(CommissionPayout::query()
            ->whereNotNull('proof_path')
            ->pluck('proof_path')
            ->all());

        $threshold = now()->subHours(max(0, $olderThanHours))->getTimestamp();
        $orphans = [];
        $deleted = 0;

        foreach ($disk->allFiles('pmb/commission-payouts') as $file) {
            if (! str_starts_with($file, 'pmb/commission-payouts/')) {
                continue;
            }

            if (isset($referenced[$file])) {
                continue;
            }

            try {
                $modified = $disk->lastModified($file);
            } catch (Throwable) {
                continue;
            }

            if ($olderThanHours > 0 && $modified > $threshold) {
                continue;
            }

            $orphans[] = $file;

            if (! $dryRun) {
                $disk->delete($file);
                $deleted++;
            }
        }

        return ['orphaned' => count($orphans), 'deleted' => $deleted, 'files' => $orphans];
    }

    public function createDraft(Referrer $referrer, array $commissionIds, User $actor, ?string $note = null): CommissionPayout
    {
        $ids = $this->normalizeIds($commissionIds);

        return $this->runWithRetry(function () use ($referrer, $ids, $actor, $note) {
            return DB::transaction(function () use ($referrer, $ids, $actor, $note) {
                $lockedReferrer = Referrer::query()->lockForUpdate()->findOrFail($referrer->id);
                if (! $lockedReferrer->is_active) {
                    throw new RuntimeException('Referer nonaktif tidak dapat dibuatkan batch pembayaran.');
                }

                $commissions = $this->lockCommissions($ids);
                $allocations = $this->lockAllocations($ids);
                $amounts = $this->validatedAmounts($commissions, $allocations, $lockedReferrer->id);

                $payout = CommissionPayout::create([
                    'payout_number' => $this->generatePayoutNumber(),
                    'referrer_id' => $lockedReferrer->id,
                    'referrer_name_snapshot' => $lockedReferrer->name,
                    'kind' => CommissionPayout::KIND_PAYMENT,
                    'reverses_payout_id' => null,
                    'status' => CommissionPayout::STATUS_DRAFT,
                    'payment_method_id' => null,
                    'payment_method_name_snapshot' => null,
                    'total_amount' => $this->checkedSum(array_values($amounts)),
                    'item_count' => count($ids),
                    'is_legacy' => false,
                    'paid_at' => null,
                    'paid_by' => null,
                    'transaction_reference' => null,
                    'proof_path' => null,
                    'paid_note' => $note,
                    'correction_reason' => null,
                    'created_by' => $actor->id,
                    'cancelled_by' => null,
                    'cancelled_at' => null,
                    'cancellation_reason' => null,
                ]);

                foreach ($commissions as $commission) {
                    $item = $payout->items()->create([
                        'commission_id' => $commission->id,
                        'referrer_id' => $lockedReferrer->id,
                        'referrer_name_snapshot' => $lockedReferrer->name,
                        'payout_kind' => CommissionPayout::KIND_PAYMENT,
                        'amount' => $amounts[$commission->id],
                        'previous_commission_status' => $commission->status->value,
                        'status' => CommissionPayoutItem::STATUS_DRAFT,
                        'reverses_item_id' => null,
                    ]);

                    $allocations[$commission->id]->forceFill([
                        'state' => CommissionPayoutAllocation::STATE_RESERVED,
                        'current_payout_item_id' => $item->id,
                        'pending_reversal_item_id' => null,
                    ])->save();

                    $this->recordHistory($commission, $actor, 'payout_reserved', $commission->status, $commission->status, null, [
                        'payout_id' => $payout->id,
                        'payout_number' => $payout->payout_number,
                        'payout_item_id' => $item->id,
                        'amount' => $amounts[$commission->id],
                    ]);

                    ActivityLogger::log('commission.payout_reserved', 'Komisi dimasukkan ke draft batch '.$payout->payout_number.'.', $commission->application, [
                        'commission_id' => $commission->id,
                        'payout_id' => $payout->id,
                        'payout_item_id' => $item->id,
                    ]);
                }

                return $payout->fresh(['items', 'referrer']);
            });
        });
    }

    public function addItems(CommissionPayout $payout, array $commissionIds, User $actor): CommissionPayout
    {
        $ids = $this->normalizeIds($commissionIds);

        return $this->runWithRetry(function () use ($payout, $ids, $actor) {
            return DB::transaction(function () use ($payout, $ids, $actor) {
                $lockedPayout = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);
                $this->assertEditablePaymentDraft($lockedPayout);

                $lockedReferrer = Referrer::query()->lockForUpdate()->findOrFail($lockedPayout->referrer_id);
                $commissions = $this->lockCommissions($ids);
                $allocations = $this->lockAllocations($ids);
                $amounts = $this->validatedAmounts($commissions, $allocations, $lockedPayout->referrer_id);

                foreach ($commissions as $commission) {
                    $item = $lockedPayout->items()->create([
                        'commission_id' => $commission->id,
                        'referrer_id' => $lockedPayout->referrer_id,
                        'referrer_name_snapshot' => $lockedReferrer->name,
                        'payout_kind' => CommissionPayout::KIND_PAYMENT,
                        'amount' => $amounts[$commission->id],
                        'previous_commission_status' => $commission->status->value,
                        'status' => CommissionPayoutItem::STATUS_DRAFT,
                        'reverses_item_id' => null,
                    ]);

                    $allocations[$commission->id]->forceFill([
                        'state' => CommissionPayoutAllocation::STATE_RESERVED,
                        'current_payout_item_id' => $item->id,
                        'pending_reversal_item_id' => null,
                    ])->save();

                    $this->recordHistory($commission, $actor, 'payout_reserved', $commission->status, $commission->status, null, [
                        'payout_id' => $lockedPayout->id,
                        'payout_number' => $lockedPayout->payout_number,
                        'payout_item_id' => $item->id,
                        'amount' => $amounts[$commission->id],
                    ]);
                }

                $this->recalculateDraftTotal($lockedPayout);

                return $lockedPayout->fresh(['items', 'referrer']);
            });
        });
    }

    public function removeItem(CommissionPayout $payout, CommissionPayoutItem $item, User $actor, ?string $reason = null): CommissionPayout
    {
        return $this->runWithRetry(function () use ($payout, $item, $actor, $reason) {
            return DB::transaction(function () use ($payout, $item, $actor, $reason) {
                $lockedPayout = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);
                $this->assertEditablePaymentDraft($lockedPayout);

                $commission = ReferralCommission::query()
                    ->whereKey($item->commission_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $allocation = CommissionPayoutAllocation::query()
                    ->where('commission_id', $commission->id)
                    ->lockForUpdate()
                    ->first();
                $lockedItem = CommissionPayoutItem::query()
                    ->whereKey($item->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedItem->payout_id !== $lockedPayout->id
                    || $lockedItem->status !== CommissionPayoutItem::STATUS_DRAFT) {
                    throw new RuntimeException('Item batch ini tidak dapat dikeluarkan dari draft.');
                }

                $lockedItem->forceFill(['status' => CommissionPayoutItem::STATUS_RELEASED])->save();

                if ($allocation && (int) $allocation->current_payout_item_id === (int) $lockedItem->id) {
                    $allocation->forceFill([
                        'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
                        'current_payout_item_id' => null,
                        'pending_reversal_item_id' => null,
                    ])->save();
                }

                $this->recordHistory($commission, $actor, 'payout_item_released', $commission->status, $commission->status, $reason, [
                    'payout_id' => $lockedPayout->id,
                    'payout_number' => $lockedPayout->payout_number,
                    'payout_item_id' => $lockedItem->id,
                    'amount' => (int) $lockedItem->amount,
                ]);

                $this->recalculateDraftTotal($lockedPayout);

                return $lockedPayout->fresh(['items', 'referrer']);
            });
        });
    }

    public function cancelDraft(CommissionPayout $payout, User $actor, string $reason): CommissionPayout
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan draft batch wajib diisi.');
        }

        if ($payout->kind === CommissionPayout::KIND_REVERSAL) {
            return $this->cancelReversalDraft($payout, $actor, $reason);
        }

        return $this->runWithRetry(function () use ($payout, $actor, $reason) {
            return DB::transaction(function () use ($payout, $actor, $reason) {
                $lockedPayout = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);

                if ($lockedPayout->status !== CommissionPayout::STATUS_DRAFT) {
                    throw new RuntimeException('Hanya batch draft yang dapat dibatalkan.');
                }

                if ($lockedPayout->kind !== CommissionPayout::KIND_PAYMENT) {
                    throw new RuntimeException('Pembatalan batch reversal dilakukan melalui cancelReversalDraft().');
                }

                $draftItemIds = DB::table('commission_payout_items')
                    ->where('payout_id', $lockedPayout->id)
                    ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                    ->orderBy('id')
                    ->pluck('id', 'commission_id');

                $commissionIds = $draftItemIds->keys()->map(fn ($id) => (int) $id)->all();
                $commissions = $commissionIds !== [] ? $this->lockCommissions($commissionIds) : collect();
                $allocations = $commissionIds !== [] ? $this->lockAllocations($commissionIds) : collect();

                $items = CommissionPayoutItem::query()
                    ->whereIn('id', $draftItemIds->values()->all())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($items as $item) {
                    $item->forceFill(['status' => CommissionPayoutItem::STATUS_RELEASED])->save();

                    $allocation = $allocations->get($item->commission_id);
                    if ($allocation && (int) $allocation->current_payout_item_id === (int) $item->id) {
                        $allocation->forceFill([
                            'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
                            'current_payout_item_id' => null,
                            'pending_reversal_item_id' => null,
                        ])->save();
                    }

                    $commission = $commissions->get($item->commission_id);
                    if ($commission) {
                        $this->recordHistory($commission, $actor, 'payout_draft_cancelled', $commission->status, $commission->status, $reason, [
                            'payout_id' => $lockedPayout->id,
                            'payout_number' => $lockedPayout->payout_number,
                            'payout_item_id' => $item->id,
                            'amount' => (int) $item->amount,
                        ]);

                        ActivityLogger::log('commission.payout_draft_cancelled', 'Draft batch '.$lockedPayout->payout_number.' dibatalkan: '.$reason, $commission->application, [
                            'commission_id' => $commission->id,
                            'payout_id' => $lockedPayout->id,
                            'payout_item_id' => $item->id,
                        ]);
                    }
                }

                $lockedPayout->forceFill([
                    'status' => CommissionPayout::STATUS_CANCELLED,
                    'cancelled_by' => $actor->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ])->save();

                return $lockedPayout->fresh(['items', 'referrer']);
            });
        });
    }

    public function complete(
        CommissionPayout $payout,
        User $actor,
        int $paymentMethodId,
        ?UploadedFile $proof = null,
        ?string $transactionReference = null,
        ?string $paidAt = null,
        ?string $note = null,
    ): CommissionPayout {
        $method = PaymentMethod::query()->find($paymentMethodId);
        if (! $method || ! $method->is_active) {
            throw new RuntimeException('Metode pembayaran tidak ditemukan atau tidak aktif.');
        }

        $isCash = (bool) $method->is_cash;
        $reference = $transactionReference !== null ? trim($transactionReference) : null;

        if (! $isCash && $proof === null) {
            throw new RuntimeException('Bukti pembayaran wajib diunggah untuk metode non-tunai.');
        }

        if (! $isCash && ($reference === null || $reference === '')) {
            throw new RuntimeException('Nomor referensi transaksi wajib diisi untuk metode non-tunai.');
        }

        $paidAtCarbon = $this->parsePaidAt($paidAt);

        $proofPath = $proof !== null ? $this->storeProofFile($payout, $proof) : null;

        try {
            return $this->runWithRetry(function () use ($payout, $actor, $method, $isCash, $reference, $paidAtCarbon, $note, $proofPath) {
                return DB::transaction(function () use ($payout, $actor, $method, $isCash, $reference, $paidAtCarbon, $note, $proofPath) {
                    $lockedPayout = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);

                    if ($lockedPayout->status !== CommissionPayout::STATUS_DRAFT) {
                        throw new RuntimeException('Hanya batch draft yang dapat diselesaikan pembayarannya.');
                    }

                    if ($lockedPayout->kind !== CommissionPayout::KIND_PAYMENT || $lockedPayout->is_legacy) {
                        throw new RuntimeException('Batch ini tidak dapat diselesaikan melalui finalisasi pembayaran baru.');
                    }

                    // Global lock order: payout -> commissions -> allocations -> items.
                    // Item ids are read unlocked first only to learn which
                    // commission rows to lock; every row is re-read under
                    // lock before any mutation below.
                    $draftItemIds = DB::table('commission_payout_items')
                        ->where('payout_id', $lockedPayout->id)
                        ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                        ->orderBy('id')
                        ->pluck('id', 'commission_id');

                    if ($draftItemIds->isEmpty()) {
                        throw new RuntimeException('Batch tidak memiliki item yang dapat dibayarkan.');
                    }

                    $commissionIds = $draftItemIds->keys()->map(fn ($id) => (int) $id)->all();
                    sort($commissionIds);
                    $commissions = $this->lockCommissions($commissionIds);
                    $allocations = $this->lockAllocations($commissionIds);

                    $items = CommissionPayoutItem::query()
                        ->whereIn('id', $draftItemIds->values()->all())
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    if ($items->count() !== $draftItemIds->count()) {
                        throw new RuntimeException('Data item batch tidak konsisten.');
                    }

                    $freshMethod = PaymentMethod::query()->find($method->id);
                    if (! $freshMethod || ! $freshMethod->is_active) {
                        throw new RuntimeException('Metode pembayaran tidak aktif saat finalisasi.');
                    }

                    if (! $isCash) {
                        if ($proofPath === null && $lockedPayout->proof_path === null) {
                            throw new RuntimeException('Bukti pembayaran wajib diunggah untuk metode non-tunai.');
                        }
                        if ($reference === null || $reference === '') {
                            throw new RuntimeException('Nomor referensi transaksi wajib diisi untuk metode non-tunai.');
                        }
                    }

                    $rawAmounts = DB::table('commission_payout_items')
                        ->whereIn('id', $items->pluck('id')->all())
                        ->pluck('amount', 'id');

                    $total = 0;
                    foreach ($items as $item) {
                        $commission = $commissions->get($item->commission_id);
                        $allocation = $allocations->get($item->commission_id);

                        if (! $commission || ! $allocation) {
                            throw new RuntimeException('Data komisi atau allocation batch tidak konsisten.');
                        }

                        if (! in_array($commission->status, [
                            ReferralCommissionStatus::Approved,
                            ReferralCommissionStatus::ReadyToPay,
                        ], true)) {
                            throw new RuntimeException('Status komisi tidak lagi memungkinkan pembayaran.');
                        }

                        if ((int) $commission->referrer_id !== (int) $lockedPayout->referrer_id
                            || (int) $item->referrer_id !== (int) $lockedPayout->referrer_id) {
                            throw new RuntimeException('Penerima komisi tidak konsisten dengan penerima batch.');
                        }

                        if ($allocation->state !== CommissionPayoutAllocation::STATE_RESERVED
                            || (int) $allocation->current_payout_item_id !== (int) $item->id
                            || $allocation->is_anomalous) {
                            throw new RuntimeException('Allocation komisi tidak lagi menunjuk item batch ini.');
                        }

                        if ($commission->approved_by === null || (int) $commission->approved_by === (int) $actor->id) {
                            throw new RuntimeException('Penyelesaian pembayaran tidak boleh dilakukan oleh penyetuju komisi yang sama.');
                        }

                        $application = $commission->application()->first();
                        if (! $application || ! $application->hasReferrer()) {
                            throw new RuntimeException('Referer pendaftaran tidak ditemukan untuk salah satu komisi.');
                        }

                        $total = $this->checkedAdd($total, $this->assertSafeAmount((string) $rawAmounts[$item->id]));
                    }

                    if ($total !== (int) $lockedPayout->total_amount) {
                        throw new RuntimeException('Total batch tidak konsisten dengan jumlah itemnya.');
                    }

                    $lockedPayout->forceFill([
                        'status' => CommissionPayout::STATUS_PAID,
                        'payment_method_id' => $freshMethod->id,
                        'payment_method_name_snapshot' => $freshMethod->name,
                        'paid_at' => $paidAtCarbon,
                        'paid_by' => $actor->id,
                        'transaction_reference' => $reference,
                        'proof_path' => $proofPath ?? $lockedPayout->proof_path,
                        'paid_note' => $note ?? $lockedPayout->paid_note,
                    ])->save();

                    foreach ($items as $item) {
                        $commission = $commissions->get($item->commission_id);
                        $fromStatus = $commission->status;

                        $item->forceFill(['status' => CommissionPayoutItem::STATUS_PAID])->save();

                        $allocations->get($item->commission_id)->forceFill([
                            'state' => CommissionPayoutAllocation::STATE_PAID,
                            'current_payout_item_id' => $item->id,
                            'pending_reversal_item_id' => null,
                        ])->save();

                        $commission->forceFill([
                            'status' => ReferralCommissionStatus::Paid->value,
                            'paid_by' => $actor->id,
                            'paid_at' => $paidAtCarbon,
                            'paid_note' => $note,
                        ])->save();

                        $this->recordHistory($commission, $actor, 'payout_paid', $fromStatus, ReferralCommissionStatus::Paid, $note, [
                            'payout_id' => $lockedPayout->id,
                            'payout_number' => $lockedPayout->payout_number,
                            'payout_item_id' => $item->id,
                            'amount' => (int) $item->amount,
                            'payment_method_id' => $freshMethod->id,
                            'payment_method_name_snapshot' => $freshMethod->name,
                        ]);

                        ActivityLogger::log('commission.payout_paid', 'Komisi dibayarkan melalui batch '.$lockedPayout->payout_number.'.', $commission->application, [
                            'commission_id' => $commission->id,
                            'payout_id' => $lockedPayout->id,
                            'payout_item_id' => $item->id,
                        ]);
                    }

                    return $lockedPayout->fresh(['items', 'referrer', 'paymentMethod']);
                });
            });
        } catch (Throwable $e) {
            if ($proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }

            throw $e;
        }
    }

    /**
     * Create a full reversal draft against a paid payment payout. The
     * original payout and items are never modified; commissions move to
     * allocation state `reversing` while the reversal is still a draft, so
     * the original payment remains effective until completion.
     */
    public function createReversalDraft(CommissionPayout $original, User $actor, string $reason): CommissionPayout
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan reversal wajib diisi.');
        }

        return $this->runWithRetry(function () use ($original, $actor, $reason) {
            return DB::transaction(function () use ($original, $actor, $reason) {
                $lockedOriginal = CommissionPayout::query()->lockForUpdate()->findOrFail($original->id);

                if ($lockedOriginal->kind !== CommissionPayout::KIND_PAYMENT) {
                    throw new RuntimeException('Reversal hanya dapat dibuat terhadap payout pembayaran.');
                }

                if ($lockedOriginal->status !== CommissionPayout::STATUS_PAID) {
                    throw new RuntimeException('Reversal hanya dapat dibuat terhadap payout yang sudah dibayar.');
                }

                $liveReversal = CommissionPayout::query()
                    ->where('kind', CommissionPayout::KIND_REVERSAL)
                    ->where('reverses_payout_id', $lockedOriginal->id)
                    ->whereIn('status', [CommissionPayout::STATUS_DRAFT, CommissionPayout::STATUS_PAID])
                    ->exists();
                if ($liveReversal) {
                    throw new RuntimeException('Payout ini sudah memiliki reversal yang aktif atau efektif.');
                }

                $itemRefs = DB::table('commission_payout_items')
                    ->where('payout_id', $lockedOriginal->id)
                    ->where('status', CommissionPayoutItem::STATUS_PAID)
                    ->orderBy('id')
                    ->pluck('commission_id', 'id');

                if ($itemRefs->isEmpty()) {
                    throw new RuntimeException('Payout asal tidak memiliki item berbayar untuk direversal.');
                }

                $commissionIds = $itemRefs->values()->map(fn ($id) => (int) $id)->all();
                sort($commissionIds);
                $commissions = $this->lockCommissions($commissionIds);
                $allocations = $this->lockAllocations($commissionIds);

                $originalItems = CommissionPayoutItem::query()
                    ->whereIn('id', $itemRefs->keys()->all())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($originalItems->count() !== $itemRefs->count()) {
                    throw new RuntimeException('Data item payout asal tidak konsisten.');
                }

                $rawAmounts = DB::table('commission_payout_items')
                    ->whereIn('id', $originalItems->pluck('id')->all())
                    ->pluck('amount', 'id');

                $amounts = [];
                foreach ($originalItems as $item) {
                    $commission = $commissions->get($item->commission_id);
                    $allocation = $allocations->get($item->commission_id);

                    if (! $commission || ! $allocation) {
                        throw new RuntimeException('Data komisi atau allocation payout asal tidak konsisten.');
                    }

                    if ($commission->status !== ReferralCommissionStatus::Paid) {
                        throw new RuntimeException('Status komisi tidak lagi paid untuk payout asal ini.');
                    }

                    if ($allocation->state !== CommissionPayoutAllocation::STATE_PAID
                        || (int) $allocation->current_payout_item_id !== (int) $item->id
                        || $allocation->is_anomalous) {
                        throw new RuntimeException('Allocation komisi tidak lagi menunjuk item payout asal ini.');
                    }

                    $amounts[$item->id] = $this->assertSafeAmount((string) $rawAmounts[$item->id]);
                }

                $total = $this->checkedSum(array_values($amounts));
                if ($total !== (int) $lockedOriginal->total_amount) {
                    throw new RuntimeException('Total payout asal tidak konsisten dengan jumlah itemnya.');
                }

                $reversal = CommissionPayout::create([
                    'payout_number' => $this->generatePayoutNumber(),
                    'referrer_id' => $lockedOriginal->referrer_id,
                    'referrer_name_snapshot' => $lockedOriginal->referrer_name_snapshot,
                    'kind' => CommissionPayout::KIND_REVERSAL,
                    'reverses_payout_id' => $lockedOriginal->id,
                    'status' => CommissionPayout::STATUS_DRAFT,
                    'payment_method_id' => null,
                    'payment_method_name_snapshot' => null,
                    'total_amount' => -$total,
                    'item_count' => $originalItems->count(),
                    'is_legacy' => false,
                    'paid_at' => null,
                    'paid_by' => null,
                    'transaction_reference' => null,
                    'proof_path' => null,
                    'paid_note' => null,
                    'correction_reason' => $reason,
                    'created_by' => $actor->id,
                    'cancelled_by' => null,
                    'cancelled_at' => null,
                    'cancellation_reason' => null,
                ]);

                foreach ($originalItems as $originalItem) {
                    $reversalItem = $reversal->items()->create([
                        'commission_id' => $originalItem->commission_id,
                        'referrer_id' => $originalItem->referrer_id,
                        'referrer_name_snapshot' => $originalItem->referrer_name_snapshot,
                        'payout_kind' => CommissionPayout::KIND_REVERSAL,
                        'amount' => $amounts[$originalItem->id],
                        'previous_commission_status' => $originalItem->previous_commission_status,
                        'status' => CommissionPayoutItem::STATUS_DRAFT,
                        'reverses_item_id' => $originalItem->id,
                    ]);

                    $allocations->get($originalItem->commission_id)->forceFill([
                        'state' => CommissionPayoutAllocation::STATE_REVERSING,
                        'current_payout_item_id' => $originalItem->id,
                        'pending_reversal_item_id' => $reversalItem->id,
                    ])->save();

                    $commission = $commissions->get($originalItem->commission_id);
                    $this->recordHistory($commission, $actor, 'reversal_reserved', ReferralCommissionStatus::Paid, ReferralCommissionStatus::Paid, $reason, [
                        'payout_id' => $reversal->id,
                        'payout_number' => $reversal->payout_number,
                        'payout_item_id' => $reversalItem->id,
                        'reverses_payout_id' => $lockedOriginal->id,
                        'reverses_item_id' => $originalItem->id,
                        'amount' => $amounts[$originalItem->id],
                    ]);

                    ActivityLogger::log('commission.reversal_reserved', 'Reversal draft '.$reversal->payout_number.' dibuat terhadap '.$lockedOriginal->payout_number.'.', $commission->application, [
                        'commission_id' => $commission->id,
                        'payout_id' => $reversal->id,
                        'reverses_payout_id' => $lockedOriginal->id,
                    ]);
                }

                return $reversal->fresh(['items', 'referrer', 'reversesPayout']);
            });
        });
    }

    public function cancelReversalDraft(CommissionPayout $payout, User $actor, string $reason): CommissionPayout
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan reversal draft wajib diisi.');
        }

        return $this->runWithRetry(function () use ($payout, $actor, $reason) {
            return DB::transaction(function () use ($payout, $actor, $reason) {
                $lockedPayout = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);

                if ($lockedPayout->kind !== CommissionPayout::KIND_REVERSAL
                    || $lockedPayout->status !== CommissionPayout::STATUS_DRAFT) {
                    throw new RuntimeException('Hanya reversal draft yang dapat dibatalkan.');
                }

                $itemRefs = DB::table('commission_payout_items')
                    ->where('payout_id', $lockedPayout->id)
                    ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                    ->orderBy('id')
                    ->pluck('reverses_item_id', 'commission_id');

                $commissionIds = $itemRefs->keys()->map(fn ($id) => (int) $id)->all();
                sort($commissionIds);
                $commissions = $commissionIds !== [] ? $this->lockCommissions($commissionIds) : collect();
                $allocations = $commissionIds !== [] ? $this->lockAllocations($commissionIds) : collect();

                $items = CommissionPayoutItem::query()
                    ->where('payout_id', $lockedPayout->id)
                    ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($items as $item) {
                    $item->forceFill(['status' => CommissionPayoutItem::STATUS_RELEASED])->save();

                    $allocation = $allocations->get($item->commission_id);
                    if ($allocation
                        && (int) $allocation->pending_reversal_item_id === (int) $item->id
                        && (int) $allocation->current_payout_item_id === (int) $item->reverses_item_id) {
                        $allocation->forceFill([
                            'state' => CommissionPayoutAllocation::STATE_PAID,
                            'current_payout_item_id' => $item->reverses_item_id,
                            'pending_reversal_item_id' => null,
                        ])->save();
                    }

                    $commission = $commissions->get($item->commission_id);
                    if ($commission) {
                        $this->recordHistory($commission, $actor, 'reversal_draft_cancelled', ReferralCommissionStatus::Paid, ReferralCommissionStatus::Paid, $reason, [
                            'payout_id' => $lockedPayout->id,
                            'payout_number' => $lockedPayout->payout_number,
                            'payout_item_id' => $item->id,
                            'reverses_item_id' => $item->reverses_item_id,
                            'amount' => (int) $item->amount,
                        ]);
                    }
                }

                $lockedPayout->forceFill([
                    'status' => CommissionPayout::STATUS_CANCELLED,
                    'cancelled_by' => $actor->id,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ])->save();

                return $lockedPayout->fresh(['items', 'referrer', 'reversesPayout']);
            });
        });
    }

    /**
     * Complete a reversal draft. Legacy items whose previous status is
     * unknown (NULL) restore the commission to pending_approval with its
     * approval cleared — a safe neutral state requiring fresh approval —
     * instead of guessing an earlier approved/ready state.
     */
    public function completeReversal(
        CommissionPayout $payout,
        User $actor,
        int $paymentMethodId,
        ?UploadedFile $proof = null,
        ?string $transactionReference = null,
        ?string $paidAt = null,
        ?string $note = null,
    ): CommissionPayout {
        $method = PaymentMethod::query()->find($paymentMethodId);
        if (! $method || ! $method->is_active) {
            throw new RuntimeException('Metode pembayaran tidak ditemukan atau tidak aktif.');
        }

        $isCash = (bool) $method->is_cash;
        $reference = $transactionReference !== null ? trim($transactionReference) : null;

        if (! $isCash && $proof === null) {
            throw new RuntimeException('Bukti reversal wajib diunggah untuk metode non-tunai.');
        }

        if (! $isCash && ($reference === null || $reference === '')) {
            throw new RuntimeException('Nomor referensi transaksi wajib diisi untuk metode non-tunai.');
        }

        $paidAtCarbon = $this->parsePaidAt($paidAt);
        $proofPath = $proof !== null ? $this->storeProofFile($payout, $proof) : null;

        try {
            return $this->runWithRetry(function () use ($payout, $actor, $method, $isCash, $reference, $paidAtCarbon, $note, $proofPath) {
                return DB::transaction(function () use ($payout, $actor, $method, $isCash, $reference, $paidAtCarbon, $note, $proofPath) {
                    $lockedReversal = CommissionPayout::query()->lockForUpdate()->findOrFail($payout->id);

                    if ($lockedReversal->kind !== CommissionPayout::KIND_REVERSAL
                        || $lockedReversal->status !== CommissionPayout::STATUS_DRAFT) {
                        throw new RuntimeException('Hanya reversal draft yang dapat diselesaikan.');
                    }

                    $original = CommissionPayout::query()
                        ->whereKey($lockedReversal->reverses_payout_id)
                        ->lockForUpdate()
                        ->first();
                    if (! $original || $original->kind !== CommissionPayout::KIND_PAYMENT
                        || $original->status !== CommissionPayout::STATUS_PAID) {
                        throw new RuntimeException('Payout asal reversal tidak lagi valid.');
                    }

                    $itemRefs = DB::table('commission_payout_items')
                        ->where('payout_id', $lockedReversal->id)
                        ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                        ->orderBy('id')
                        ->pluck('reverses_item_id', 'commission_id');

                    if ($itemRefs->isEmpty()) {
                        throw new RuntimeException('Reversal tidak memiliki item untuk diselesaikan.');
                    }

                    $commissionIds = $itemRefs->keys()->map(fn ($id) => (int) $id)->all();
                    sort($commissionIds);
                    $commissions = $this->lockCommissions($commissionIds);
                    $allocations = $this->lockAllocations($commissionIds);

                    $items = CommissionPayoutItem::query()
                        ->where('payout_id', $lockedReversal->id)
                        ->where('status', CommissionPayoutItem::STATUS_DRAFT)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    $originalItems = CommissionPayoutItem::query()
                        ->whereIn('id', $items->pluck('reverses_item_id')->map(fn ($id) => (int) $id)->all())
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    $freshMethod = PaymentMethod::query()->find($method->id);
                    if (! $freshMethod || ! $freshMethod->is_active) {
                        throw new RuntimeException('Metode pembayaran tidak aktif saat finalisasi reversal.');
                    }

                    if (! $isCash && $proofPath === null && $lockedReversal->proof_path === null) {
                        throw new RuntimeException('Bukti reversal wajib diunggah untuk metode non-tunai.');
                    }

                    if (! $isCash && ($reference === null || $reference === '')) {
                        throw new RuntimeException('Nomor referensi transaksi wajib diisi untuk metode non-tunai.');
                    }

                    $rawItemAmounts = DB::table('commission_payout_items')
                        ->whereIn('id', $items->pluck('id')->all())
                        ->pluck('amount', 'id');
                    $rawOriginalAmounts = DB::table('commission_payout_items')
                        ->whereIn('id', $originalItems->keys()->all())
                        ->pluck('amount', 'id');

                    $total = 0;
                    $plan = [];
                    foreach ($items as $item) {
                        $originalItem = $originalItems->get($item->reverses_item_id);
                        $commission = $commissions->get($item->commission_id);
                        $allocation = $allocations->get($item->commission_id);

                        if (! $originalItem || ! $commission || ! $allocation) {
                            throw new RuntimeException('Data item reversal tidak konsisten dengan payout asal.');
                        }

                        if ((int) $originalItem->payout_id !== (int) $original->id
                            || (int) $originalItem->commission_id !== (int) $item->commission_id
                            || $originalItem->status !== CommissionPayoutItem::STATUS_PAID) {
                            throw new RuntimeException('Item asal reversal tidak sesuai.');
                        }

                        $amount = $this->assertSafeAmount((string) $rawItemAmounts[$item->id]);
                        if (bccomp((string) $rawOriginalAmounts[$originalItem->id], (string) $amount, 0) !== 0) {
                            throw new RuntimeException('Nominal reversal berbeda dari item asal.');
                        }

                        if ($commission->status !== ReferralCommissionStatus::Paid) {
                            throw new RuntimeException('Status komisi tidak lagi paid untuk reversal ini.');
                        }

                        if ($allocation->state !== CommissionPayoutAllocation::STATE_REVERSING
                            || (int) $allocation->current_payout_item_id !== (int) $originalItem->id
                            || (int) $allocation->pending_reversal_item_id !== (int) $item->id
                            || $allocation->is_anomalous) {
                            throw new RuntimeException('Allocation komisi tidak lagi menunjuk pasangan item asal/reversal.');
                        }

                        if ($commission->approved_by !== null && (int) $commission->approved_by === (int) $actor->id) {
                            throw new RuntimeException('Penyelesaian reversal tidak boleh dilakukan oleh penyetuju komisi yang sama.');
                        }

                        $total = $this->checkedAdd($total, $amount);
                        $plan[] = [$item, $originalItem, $commission, $allocation, $amount];
                    }

                    if ($total !== (int) $original->total_amount
                        || $total !== -(int) $lockedReversal->total_amount
                        || count($plan) !== $originalItems->count()) {
                        throw new RuntimeException('Himpunan atau total reversal tidak sama dengan payout asal.');
                    }

                    $lockedReversal->forceFill([
                        'status' => CommissionPayout::STATUS_PAID,
                        'payment_method_id' => $freshMethod->id,
                        'payment_method_name_snapshot' => $freshMethod->name,
                        'paid_at' => $paidAtCarbon,
                        'paid_by' => $actor->id,
                        'transaction_reference' => $reference,
                        'proof_path' => $proofPath ?? $lockedReversal->proof_path,
                        'paid_note' => $note ?? $lockedReversal->paid_note,
                    ])->save();

                    foreach ($plan as [$item, $originalItem, $commission, $allocation, $amount]) {
                        $item->forceFill(['status' => CommissionPayoutItem::STATUS_PAID])->save();

                        $allocation->forceFill([
                            'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
                            'current_payout_item_id' => null,
                            'pending_reversal_item_id' => null,
                        ])->save();

                        $previous = $originalItem->previous_commission_status;
                        if ($previous !== null && in_array($previous, [
                            ReferralCommissionStatus::Approved->value,
                            ReferralCommissionStatus::ReadyToPay->value,
                        ], true)) {
                            $targetStatus = $previous;
                            $commission->forceFill(['status' => $targetStatus])->save();
                        } else {
                            // Unknown pre-payment status (legacy items): safe
                            // neutral state requiring fresh approval.
                            $targetStatus = ReferralCommissionStatus::PendingApproval->value;
                            $commission->forceFill([
                                'status' => $targetStatus,
                                'approved_by' => null,
                                'approved_at' => null,
                            ])->save();
                        }

                        $this->recordHistory($commission, $actor, 'reversal_completed', ReferralCommissionStatus::Paid, $targetStatus, $lockedReversal->correction_reason, [
                            'payout_id' => $lockedReversal->id,
                            'payout_number' => $lockedReversal->payout_number,
                            'payout_item_id' => $item->id,
                            'reverses_payout_id' => $original->id,
                            'reverses_payout_number' => $original->payout_number,
                            'reverses_item_id' => $originalItem->id,
                            'amount' => $amount,
                            'previous_commission_status' => $previous,
                        ]);

                        ActivityLogger::log('commission.reversal_completed', 'Reversal '.$lockedReversal->payout_number.' diselesaikan untuk '.$original->payout_number.'.', $commission->application, [
                            'commission_id' => $commission->id,
                            'payout_id' => $lockedReversal->id,
                            'reverses_payout_id' => $original->id,
                        ]);
                    }

                    return $lockedReversal->fresh(['items', 'referrer', 'reversesPayout']);
                });
            });
        } catch (Throwable $e) {
            if ($proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }

            throw $e;
        }
    }

    private function storeProofFile(CommissionPayout $payout, UploadedFile $proof): string
    {
        $this->assertValidProofFile($proof);
        $extension = strtolower($proof->getClientOriginalExtension() ?: $proof->extension());

        return $proof->storeAs(
            'pmb/commission-payouts/'.$payout->id,
            'bukti-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension,
            'local',
        );
    }

    /**
     * @param  iterable<int>  $ids
     * @return \Illuminate\Support\Collection<int|string, mixed>
     */
    private function normalizeIds(array $ids): array
    {
        $normalized = collect($ids)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->sort()
            ->values();

        if ($normalized->isEmpty()) {
            throw new RuntimeException('Pilih minimal satu komisi untuk batch pembayaran.');
        }

        return $normalized->all();
    }

    private function lockCommissions(array $ids): \Illuminate\Support\Collection
    {
        $commissions = ReferralCommission::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($commissions->count() !== count($ids)) {
            throw new RuntimeException('Sebagian komisi yang dipilih tidak ditemukan.');
        }

        return $commissions;
    }

    private function lockAllocations(array $ids): \Illuminate\Support\Collection
    {
        return CommissionPayoutAllocation::query()
            ->whereIn('commission_id', $ids)
            ->orderBy('commission_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('commission_id');
    }

    /**
     * Validate eligibility under lock and return safe integer amounts keyed
     * by commission id. Amounts are read as raw strings from the database
     * and range-checked before any integer conversion.
     *
     * @return array<int, int>
     */
    private function validatedAmounts($commissions, $allocations, int $referrerId): array
    {
        $rawAmounts = DB::table('referral_commissions')
            ->whereIn('id', $commissions->keys()->all())
            ->pluck('amount', 'id');

        $amounts = [];
        foreach ($commissions as $commission) {
            $allocation = $allocations->get($commission->id);

            if (! $allocation) {
                throw new RuntimeException('Komisi belum memiliki allocation; jalankan catch-up legacy terlebih dahulu.');
            }

            if ($allocation->is_anomalous) {
                throw new RuntimeException('Komisi berstatus anomali dan tidak dapat masuk batch pembayaran.');
            }

            if ($allocation->state !== CommissionPayoutAllocation::STATE_UNASSIGNED) {
                throw new RuntimeException('Komisi tidak berada pada state unassigned dan tidak dapat masuk batch baru.');
            }

            if (! in_array($commission->status, [
                ReferralCommissionStatus::Approved,
                ReferralCommissionStatus::ReadyToPay,
            ], true)) {
                throw new RuntimeException('Hanya komisi yang disetujui atau siap dibayarkan yang dapat masuk batch.');
            }

            if ($commission->referrer_id === null || (int) $commission->referrer_id !== $referrerId) {
                throw new RuntimeException('Seluruh komisi dalam satu batch harus memiliki referer penerima yang sama dan tertaut.');
            }

            $application = $commission->application()->first();
            if (! $application || ! $application->hasReferrer()) {
                throw new RuntimeException('Referer pendaftaran tidak ditemukan untuk salah satu komisi.');
            }

            $amounts[$commission->id] = $this->assertSafeAmount((string) $rawAmounts[$commission->id]);
        }

        // Overflow must be detectable before any row is written.
        $this->checkedSum(array_values($amounts));

        return $amounts;
    }

    private function assertSafeAmount(string $amount): int
    {
        if (bccomp($amount, '0', 0) <= 0 || bccomp($amount, (string) PHP_INT_MAX, 0) > 0) {
            throw new RuntimeException('Nominal komisi di luar rentang aman.');
        }

        $value = (int) $amount;

        if (bccomp((string) $value, $amount, 0) !== 0) {
            throw new RuntimeException('Nominal komisi di luar rentang aman.');
        }

        return $value;
    }

    private function checkedAdd(int $running, int $next): int
    {
        if ($next > PHP_INT_MAX - $running) {
            throw new RuntimeException('Total batch melebihi batas maksimum integer yang aman.');
        }

        return $running + $next;
    }

    /**
     * @param  array<int, int>  $amounts
     */
    private function checkedSum(array $amounts): int
    {
        $total = 0;
        foreach ($amounts as $amount) {
            $total = $this->checkedAdd($total, $amount);
        }

        return $total;
    }

    private function recalculateDraftTotal(CommissionPayout $payout): void
    {
        $draftItems = CommissionPayoutItem::query()
            ->where('payout_id', $payout->id)
            ->where('status', CommissionPayoutItem::STATUS_DRAFT)
            ->get();

        if ($draftItems->isEmpty()) {
            $payout->forceFill(['item_count' => 0])->save();

            return;
        }

        $rawAmounts = DB::table('commission_payout_items')
            ->whereIn('id', $draftItems->pluck('id')->all())
            ->pluck('amount', 'id');

        $amounts = $draftItems
            ->map(fn (CommissionPayoutItem $item) => $this->assertSafeAmount((string) $rawAmounts[$item->id]))
            ->all();

        $payout->forceFill([
            'total_amount' => $this->checkedSum($amounts),
            'item_count' => $draftItems->count(),
        ])->save();
    }

    private function assertEditablePaymentDraft(CommissionPayout $payout): void
    {
        if ($payout->status !== CommissionPayout::STATUS_DRAFT
            || $payout->kind !== CommissionPayout::KIND_PAYMENT
            || $payout->is_legacy) {
            throw new RuntimeException('Batch ini tidak lagi dapat diubah sebagai draft pembayaran.');
        }
    }

    private function generatePayoutNumber(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = 'PB-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
            if (! CommissionPayout::query()->where('payout_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Nomor batch pembayaran tidak dapat diterbitkan.');
    }

    private function parsePaidAt(?string $paidAt): Carbon
    {
        try {
            $parsed = $paidAt !== null && trim($paidAt) !== '' ? Carbon::parse($paidAt) : now();
        } catch (Throwable) {
            throw new RuntimeException('Tanggal pembayaran tidak valid.');
        }

        if ($parsed->isFuture()) {
            throw new RuntimeException('Tanggal pembayaran tidak boleh berada di masa depan.');
        }

        return $parsed;
    }

    private function assertValidProofFile(UploadedFile $proof): void
    {
        $extension = strtolower($proof->getClientOriginalExtension() ?: $proof->extension());
        if (! in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true) || $proof->getSize() > 5120 * 1024) {
            throw new RuntimeException('Bukti pembayaran harus berupa PDF atau gambar maksimal 5 MB.');
        }
    }

    private function recordHistory(
        ReferralCommission $commission,
        User $actor,
        string $eventType,
        mixed $from,
        mixed $to,
        ?string $reason = null,
        array $meta = [],
    ): void {
        ReferralCommissionHistory::create([
            'referral_commission_id' => $commission->id,
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'event_type' => $eventType,
            'from_status' => $from instanceof ReferralCommissionStatus ? $from->value : $from,
            'to_status' => $to instanceof ReferralCommissionStatus ? $to->value : $to,
            'reason' => $reason,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }

    private function runWithRetry(callable $operation): mixed
    {
        $attempt = 0;

        while (true) {
            try {
                return $operation();
            } catch (Throwable $e) {
                $attempt++;
                $message = $e->getMessage();
                $retryable = str_contains($message, 'Deadlock found')
                    || str_contains($message, 'Lock wait timeout')
                    || (string) $e->getCode() === '40001'
                    || str_contains($message, 'payout_number');

                if (! $retryable || $attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
