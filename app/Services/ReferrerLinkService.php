<?php

namespace App\Services;

use App\Enums\ReferralCommissionStatus;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\ReferralCommissionRule;
use App\Models\Referrer;
use App\Models\ReferrerLinkReview;
use App\Models\User;
use App\Services\Concerns\RetriesTransactionsOnDeadlock;
use App\Support\ReferrerIdentity;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Central writer for referrer identity changes (Phase 1).
 *
 * Two governed modes:
 * - mapping: attach an existing master to a legacy snapshot record. The
 *   application snapshot fields and the commission's name/category snapshot
 *   are NEVER rewritten; only the master link is added.
 * - correction: replace the recorded referrer with a (different) master and
 *   refresh snapshots from it. Reason is mandatory.
 *
 * In both modes, changing a commission's referrer while it is approved or
 * ready to pay invalidates the previous approval: the commission returns
 * to pending_approval and must be re-approved by an officer other than the
 * one who changed the referrer (enforced in CommissionService::approve).
 * Paid commissions and finally-cancelled commissions can never be re-pointed
 * through this service.
 */
class ReferrerLinkService
{
    use RetriesTransactionsOnDeadlock;

    public const MODE_MAPPING = 'mapping';

    public const MODE_CORRECTION = 'correction';

    /** Category names that count as internal referrers for new masters. */
    private const INTERNAL_CATEGORIES = [
        'Mahasiswa Aktif',
        'Dosen',
        'Tenaga Kependidikan / Pegawai',
        'Petugas PMB',
    ];

    public static function inferIsInternal(?string $categoryName): bool
    {
        return $categoryName !== null
            && in_array($categoryName, self::INTERNAL_CATEGORIES, true);
    }

    /**
     * @return array{application: Application, commission: ?ReferralCommission, approval_invalidated: bool}
     */
    public function link(
        Application $application,
        Referrer $referrer,
        User $actor,
        string $mode = self::MODE_MAPPING,
        ?string $reason = null,
        ?string $note = null,
        ?string $reviewAction = null,
    ): array {
        if (! in_array($mode, [self::MODE_MAPPING, self::MODE_CORRECTION], true)) {
            throw new RuntimeException('Mode penautan referer tidak valid.');
        }

        if ($mode === self::MODE_CORRECTION && trim((string) $reason) === '') {
            throw new RuntimeException('Alasan koreksi referer wajib diisi.');
        }

        $result = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $referrer, $actor, $mode, $reason, $note, $reviewAction) {
            $referrer->refresh();
            if (! $referrer->is_active) {
                throw new RuntimeException('Master referer nonaktif tidak dapat ditautkan.');
            }

            // Deterministic lock order: application -> commission.
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);
            $commission = ReferralCommission::query()
                ->where('application_id', $lockedApplication->id)
                ->lockForUpdate()
                ->first();

            $categoryName = ReferralCategory::query()->find($referrer->referral_category_id)?->name;

            if ($lockedApplication->referrer_id === $referrer->id
                && ($commission === null || $commission->referrer_id === $referrer->id)) {
                throw new RuntimeException('Referer sudah tertaut ke master yang sama.');
            }

            if ($commission && $commission->status === ReferralCommissionStatus::Paid) {
                throw new RuntimeException('Penerima komisi yang sudah dibayarkan tidak dapat diubah melalui penautan biasa.');
            }

            if ($commission && $commission->status === ReferralCommissionStatus::Cancelled
                && $commission->cancellation_type === 'final') {
                throw new RuntimeException('Komisi yang dibatalkan final tidak dapat diubah referernya.');
            }

            if ($commission) {
                $allocation = CommissionPayoutAllocation::query()
                    ->where('commission_id', $commission->id)
                    ->lockForUpdate()
                    ->first();
                if ($allocation && in_array($allocation->state, [
                    CommissionPayoutAllocation::STATE_RESERVED,
                    CommissionPayoutAllocation::STATE_REVERSING,
                ], true)) {
                    throw new RuntimeException('Komisi sedang berada dalam batch pembayaran; batalkan draft atau selesaikan reversal terlebih dahulu sebelum mengubah referer.');
                }
            }

            if ($mode === self::MODE_MAPPING) {
                if ($lockedApplication->referral_category_id !== null
                    && (int) $lockedApplication->referral_category_id !== (int) $referrer->referral_category_id) {
                    throw new RuntimeException('Kategori master berbeda dari kategori snapshot. Gunakan koreksi referer, bukan pemetaan.');
                }

                if ($commission && $commission->referral_category_id !== null
                    && (int) $commission->referral_category_id !== (int) $referrer->referral_category_id) {
                    throw new RuntimeException('Kategori master berbeda dari kategori snapshot komisi. Gunakan koreksi referer, bukan pemetaan.');
                }
            }

            $oldReferrerId = $commission?->referrer_id;
            $oldCategoryId = $commission?->referral_category_id;
            $oldStatus = $commission?->status;
            $oldName = $commission?->referrer_name;
            $oldAmount = $commission ? (int) $commission->amount : null;
            $approvalInvalidated = false;

            $lockedApplication->forceFill(['referrer_id' => $referrer->id]);

            if ($mode === self::MODE_CORRECTION) {
                $lockedApplication->forceFill([
                    'referrer_name' => $referrer->name,
                    'referral_category_id' => $referrer->referral_category_id,
                    'referral_category_name' => $categoryName,
                    'referrer_identity' => $referrer->phone,
                    'referrer_internal_id' => $referrer->internal_id,
                ]);
            }

            $lockedApplication->save();

            if ($commission) {
                $commission->forceFill(['referrer_id' => $referrer->id]);

                if ($mode === self::MODE_CORRECTION) {
                    $categoryChanged = $oldCategoryId !== null
                        && (int) $oldCategoryId !== (int) $referrer->referral_category_id;

                    $commission->forceFill([
                        'referrer_name' => $referrer->name,
                        'referral_category_id' => $referrer->referral_category_id,
                        'referral_category_name' => $categoryName,
                    ]);

                    if ($categoryChanged) {
                        $rule = ReferralCommissionRule::findFor(
                            $lockedApplication->admission_path_id,
                            $referrer->referral_category_id,
                        );
                        if (! $rule) {
                            throw new RuntimeException('Tidak ada aturan komisi aktif untuk kategori baru pada jalur pendaftaran ini.');
                        }

                        $commission->forceFill([
                            'amount' => $rule->amount,
                            'commission_rule_id' => $rule->id,
                        ]);
                    }
                }

                if (in_array($commission->status, [
                    ReferralCommissionStatus::Approved,
                    ReferralCommissionStatus::ReadyToPay,
                ], true)) {
                    $commission->forceFill([
                        'status' => ReferralCommissionStatus::PendingApproval->value,
                        'approved_by' => null,
                        'approved_at' => null,
                    ]);
                    $approvalInvalidated = true;
                }

                $commission->forceFill([
                    'referrer_changed_by' => $actor->id,
                    'referrer_changed_at' => now(),
                ]);
                $commission->save();

                ReferralCommissionHistory::create([
                    'referral_commission_id' => $commission->id,
                    'actor_id' => $actor->id,
                    'actor_name' => $actor->name,
                    'event_type' => 'referrer_changed',
                    'from_status' => $oldStatus?->value,
                    'to_status' => $commission->status->value,
                    'reason' => $reason ?: 'Penautan master referer.',
                    'meta' => [
                        'mode' => $mode,
                        'approval_invalidated' => $approvalInvalidated,
                        'old_referrer_id' => $oldReferrerId,
                        'new_referrer_id' => $referrer->id,
                        'old_category_id' => $oldCategoryId,
                        'new_category_id' => $referrer->referral_category_id,
                        'old_referrer_name' => $oldName,
                        'new_referrer_name' => $commission->referrer_name,
                        'old_amount' => $oldAmount,
                        'new_amount' => (int) $commission->amount,
                    ],
                ]);
            }

            ReferrerLinkReview::create([
                'application_id' => $lockedApplication->id,
                'referrer_id' => $referrer->id,
                'action' => $reviewAction ?: ($mode === self::MODE_CORRECTION
                    ? ReferrerLinkReview::ACTION_CORRECTED
                    : ReferrerLinkReview::ACTION_LINKED),
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'note' => $note ?: $reason,
            ]);

            ActivityLogger::log(
                'referrer.linked',
                'Master referer ditautkan petugas: '.$referrer->name.' ('.($categoryName ?? '-').').',
                $lockedApplication,
                [
                    'referrer_id' => $referrer->id,
                    'mode' => $mode,
                    'approval_invalidated' => $approvalInvalidated,
                ],
            );

            return [
                'application' => $lockedApplication->fresh(['referrer', 'referralCommission']),
                'commission' => $commission?->fresh(),
                'approval_invalidated' => $approvalInvalidated,
            ];
        }));

        return $result;
    }

    /**
     * Create a new referrer master from officer-confirmed data (typically
     * prefilled from a legacy snapshot) and link it in the same operation.
     *
     * @param  array{referral_category_id: int, name: string, internal_id?: ?string, phone?: ?string, email?: ?string, notes?: ?string, is_internal?: bool}  $data
     * @return array{application: Application, commission: ?ReferralCommission, approval_invalidated: bool, referrer: Referrer}
     */
    public function createAndLink(Application $application, array $data, User $actor, ?string $note = null): array
    {
        $result = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $data, $actor, $note) {
            $referrer = Referrer::create([
                'referral_category_id' => $data['referral_category_id'],
                'name' => trim($data['name']),
                'internal_id' => isset($data['internal_id']) && trim((string) $data['internal_id']) !== ''
                    ? trim((string) $data['internal_id']) : null,
                'phone' => isset($data['phone']) && trim((string) $data['phone']) !== ''
                    ? trim((string) $data['phone']) : null,
                'email' => isset($data['email']) && trim((string) $data['email']) !== ''
                    ? trim((string) $data['email']) : null,
                'is_internal' => $data['is_internal'] ?? false,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $linked = $this->link(
                $application,
                $referrer,
                $actor,
                self::MODE_MAPPING,
                null,
                $note,
                ReferrerLinkReview::ACTION_CREATED_AND_LINKED,
            );

            return array_merge($linked, ['referrer' => $referrer]);
        }));

        return $result;
    }

    /**
     * Mark a legacy snapshot as reviewed while intentionally leaving it
     * without a master. Snapshot data is untouched; the decision is recorded.
     */
    public function markSkipped(Application $application, User $actor, string $note): void
    {
        if (trim($note) === '') {
            throw new RuntimeException('Catatan peninjauan wajib diisi.');
        }

        $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $actor, $note) {
            $lockedApplication = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($lockedApplication->referrer_id !== null) {
                throw new RuntimeException('Pendaftaran ini sudah tertaut ke master referer.');
            }

            ReferrerLinkReview::create([
                'application_id' => $lockedApplication->id,
                'referrer_id' => null,
                'action' => ReferrerLinkReview::ACTION_SKIPPED_UNLINKED,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'note' => $note,
            ]);
        }));
    }

    /**
     * Exact-match resolution used after an officer records a free-form
     * referrer snapshot: same category, same normalized NIM/NIP, and same
     * normalized name. Anything less than that exact triple does not link.
     */
    public function resolveExactMaster(string $name, ?int $categoryId, ?string $internalId): ?Referrer
    {
        $normalizedInternalId = ReferrerIdentity::normalizeInternalId($internalId);
        $normalizedName = ReferrerIdentity::normalizeName($name);

        if ($normalizedInternalId === null || $categoryId === null || $normalizedName === null) {
            return null;
        }

        return Referrer::query()
            ->active()
            ->where('referral_category_id', $categoryId)
            ->withNormalizedInternalId($normalizedInternalId)
            ->get()
            ->first(fn (Referrer $candidate) => ReferrerIdentity::normalizeName($candidate->name) === $normalizedName);
    }

    /**
     * Synchronize commission state after ApplicationService::recordReferrer
     * rewrote the free-form snapshot inside the caller's transaction.
     * The caller must already hold the application save within an open
     * transaction; this method locks and updates the commission row.
     *
     * @param  array<string, mixed>  $before  snapshot fields before the edit
     * @param  array<string, mixed>  $after  snapshot fields after the edit
     */
    public function syncAfterSnapshotCorrection(
        Application $application,
        User $actor,
        array $before,
        array $after,
        ?Referrer $exactMaster,
        string $reason,
    ): void {
        $commission = ReferralCommission::query()
            ->where('application_id', $application->id)
            ->lockForUpdate()
            ->first();

        $identityChanged = ($before['referrer_name'] ?? null) !== ($after['referrer_name'] ?? null)
            || (isset($before['referral_category_id'], $after['referral_category_id'])
                && (int) $before['referral_category_id'] !== (int) $after['referral_category_id'])
            || ($before['referrer_internal_id'] ?? null) !== ($after['referrer_internal_id'] ?? null);

        // Target master link per row: an exact match wins; a genuine identity
        // change unlinks (the old master no longer describes the snapshot);
        // otherwise the existing valid link is preserved. Notes/contact-only
        // edits must never silently drop a valid link just because exact
        // resolution found no candidate this time.
        $oldApplicationReferrerId = $application->referrer_id;
        $applicationTargetReferrerId = $exactMaster?->id
            ?? ($identityChanged ? null : $oldApplicationReferrerId);

        if (! $commission) {
            $application->forceFill(['referrer_id' => $applicationTargetReferrerId])->save();

            return;
        }

        if ($commission->status === ReferralCommissionStatus::Paid) {
            throw new RuntimeException('Referensi tidak dapat diubah karena komisi sudah dibayarkan.');
        }

        if ($commission->status === ReferralCommissionStatus::Cancelled
            && $commission->cancellation_type === 'final') {
            throw new RuntimeException('Komisi yang dibatalkan final tidak dapat diubah referernya.');
        }

        $allocation = CommissionPayoutAllocation::query()
            ->where('commission_id', $commission->id)
            ->lockForUpdate()
            ->first();
        if ($allocation && in_array($allocation->state, [
            CommissionPayoutAllocation::STATE_RESERVED,
            CommissionPayoutAllocation::STATE_REVERSING,
        ], true)) {
            throw new RuntimeException('Komisi sedang berada dalam batch pembayaran; batalkan draft atau selesaikan reversal terlebih dahulu sebelum mengubah referer.');
        }

        $oldCategoryId = $commission->referral_category_id;
        $oldStatus = $commission->status;
        $oldReferrerId = $commission->referrer_id;
        $oldAmount = (int) $commission->amount;
        $approvalInvalidated = false;

        $commissionTargetReferrerId = $exactMaster?->id
            ?? ($identityChanged ? null : $oldReferrerId);
        $linkChanged = $applicationTargetReferrerId !== $oldApplicationReferrerId
            || $commissionTargetReferrerId !== $oldReferrerId;

        $application->forceFill(['referrer_id' => $applicationTargetReferrerId])->save();

        $commission->forceFill(['referrer_id' => $commissionTargetReferrerId]);

        if ($identityChanged) {
            $commission->forceFill([
                'referrer_name' => $after['referrer_name'],
                'referral_category_id' => $after['referral_category_id'],
                'referral_category_name' => $after['referral_category_name'],
            ]);
        }

        if ($identityChanged && $oldCategoryId !== null
            && (int) $oldCategoryId !== (int) $after['referral_category_id']) {
            $rule = ReferralCommissionRule::findFor(
                $application->admission_path_id,
                (int) $after['referral_category_id'],
            );
            if (! $rule) {
                throw new RuntimeException('Tidak ada aturan komisi aktif untuk kategori baru pada jalur pendaftaran ini.');
            }

            $commission->forceFill([
                'amount' => $rule->amount,
                'commission_rule_id' => $rule->id,
            ]);
        }

        if (($identityChanged || $linkChanged) && in_array($commission->status, [
            ReferralCommissionStatus::Approved,
            ReferralCommissionStatus::ReadyToPay,
        ], true)) {
            $commission->forceFill([
                'status' => ReferralCommissionStatus::PendingApproval->value,
                'approved_by' => null,
                'approved_at' => null,
            ]);
            $approvalInvalidated = true;
        }

        if ($identityChanged || $linkChanged) {
            $commission->forceFill([
                'referrer_changed_by' => $actor->id,
                'referrer_changed_at' => now(),
            ]);
        }

        $commission->save();

        if ($identityChanged || $linkChanged || $approvalInvalidated) {
            ReferralCommissionHistory::create([
                'referral_commission_id' => $commission->id,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'event_type' => 'referrer_changed',
                'from_status' => $oldStatus?->value,
                'to_status' => $commission->status->value,
                'reason' => $reason,
                'meta' => [
                    'mode' => self::MODE_CORRECTION,
                    'source' => 'record_referrer',
                    'approval_invalidated' => $approvalInvalidated,
                    'identity_changed' => $identityChanged,
                    'link_changed' => $linkChanged,
                    'old_referrer_id' => $oldReferrerId,
                    'new_referrer_id' => $commissionTargetReferrerId,
                    'old_application_referrer_id' => $oldApplicationReferrerId,
                    'new_application_referrer_id' => $applicationTargetReferrerId,
                    'old_category_id' => $oldCategoryId,
                    'new_category_id' => $after['referral_category_id'],
                    'old_referrer_name' => $before['referrer_name'] ?? null,
                    'new_referrer_name' => $after['referrer_name'] ?? null,
                    'old_amount' => $oldAmount,
                    'new_amount' => (int) $commission->amount,
                ],
            ]);
        }
    }
}
