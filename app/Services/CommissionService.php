<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ReferralCommissionStatus;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\ReferralCommission;
use App\Models\ReferralCommissionHistory;
use App\Models\ReferralCommissionRule;
use App\Models\User;
use App\Services\Concerns\RetriesTransactionsOnDeadlock;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Referral commission lifecycle.
 *
 * A commission is a separate entitlement from the applicant's registration
 * fee: it never reduces the applicant's invoice. It is generated exactly
 * once — when the registration payment is verified and an active rule
 * matches the application's path + referrer category — and then moves
 * through approval/payout states with an audit trail.
 *
 * Every transition writes an append-only ReferralCommissionHistory row in
 * the same transaction. Cancellation distinguishes a temporary recording
 * error (correctable, reopenable by a different officer) from a final
 * cancellation (never reactivatable). Payment completion itself lives in
 * CommissionPayoutService; commissions only become paid through a payout.
 */
class CommissionService
{
    use RetriesTransactionsOnDeadlock;

    public const CANCELLATION_TEMPORARY = 'temporary';

    public const CANCELLATION_FINAL = 'final';

    /**
     * Generate the commission for a verified payment, if eligible.
     * Idempotent: a second call for the same application returns the
     * existing record instead of creating a duplicate.
     */
    public function generateForApplication(Application $application): ?ReferralCommission
    {
        $application->refresh()->loadMissing(['payment', 'referralCategory']);

        $existing = ReferralCommission::query()
            ->where('application_id', $application->id)
            ->first();
        if ($existing) {
            return $existing;
        }

        if (! $application->hasReferrer()
            || $application->payment?->status !== PaymentStatus::Verified) {
            return null;
        }

        $rule = ReferralCommissionRule::findFor(
            $application->admission_path_id,
            $application->referral_category_id,
        );
        if (! $rule) {
            return null;
        }

        $commission = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($application, $rule) {
            $commission = ReferralCommission::create([
                'application_id' => $application->id,
                'referrer_id' => $application->referrer_id,
                'commission_rule_id' => $rule->id,
                'payment_id' => $application->payment->id,
                'admission_path_id' => $application->admission_path_id,
                'referral_category_id' => $application->referral_category_id,
                'referrer_name' => $application->referrer_name,
                'referral_category_name' => $application->referral_category_name
                    ?? $application->referralCategory?->name,
                'amount' => $rule->amount,
            ]);
            // Status is deliberately not mass-assigned (database default is
            // pending_approval); set it explicitly through forceFill.
            $commission->forceFill([
                'status' => ReferralCommissionStatus::PendingApproval->value,
            ])->save();

            CommissionPayoutAllocation::create([
                'commission_id' => $commission->id,
                'current_payout_item_id' => null,
                'pending_reversal_item_id' => null,
                'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
                'is_anomalous' => false,
                'anomaly_note' => null,
            ]);

            $this->recordHistory($commission, null, 'generated', null, ReferralCommissionStatus::PendingApproval, null, [
                'amount' => $commission->amount,
                'referrer_id' => $commission->referrer_id,
                'commission_rule_id' => $rule->id,
                'referral_category_id' => $commission->referral_category_id,
            ]);

            return $commission;
        }));

        ActivityLogger::log(
            'commission.generated',
            'Komisi referensi tercatat sebesar Rp'.number_format($commission->amount, 0, ',', '.').' untuk '.$commission->referrer_name.'.',
            $application,
            ['commission_id' => $commission->id, 'amount' => $commission->amount],
        );

        return $commission;
    }

    public function approve(ReferralCommission $commission, User $actor): ReferralCommission
    {
        $approved = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($commission, $actor) {
            $locked = ReferralCommission::query()->lockForUpdate()->findOrFail($commission->id);

            if ($locked->status !== ReferralCommissionStatus::PendingApproval) {
                throw new RuntimeException('Status komisi saat ini "'.$locked->status->label().'" tidak memungkinkan untuk disetujui.');
            }

            if ($locked->referrer_changed_by !== null
                && (int) $locked->referrer_changed_by === (int) $actor->id) {
                throw new RuntimeException('Perubahan penerima referer harus disetujui oleh petugas lain.');
            }

            $application = $locked->application()->first();
            if (! $application || ! $application->hasReferrer()) {
                throw new RuntimeException('Referer pendaftaran tidak ditemukan; komisi tidak dapat disetujui.');
            }

            $locked->forceFill([
                'status' => ReferralCommissionStatus::Approved->value,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'referrer_changed_by' => null,
                'referrer_changed_at' => null,
            ])->save();

            $this->recordHistory($locked, $actor, 'approved', ReferralCommissionStatus::PendingApproval, ReferralCommissionStatus::Approved);

            return $locked->fresh();
        }));

        ActivityLogger::log('commission.approved', 'Komisi referensi disetujui.', $approved->application, [
            'commission_id' => $approved->id,
        ]);

        return $approved;
    }

    public function markReadyToPay(ReferralCommission $commission, User $actor): ReferralCommission
    {
        $result = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($commission, $actor) {
            $locked = ReferralCommission::query()->lockForUpdate()->findOrFail($commission->id);
            $this->assertStatus($locked, ReferralCommissionStatus::Approved, 'ditandai siap dibayarkan');

            $locked->forceFill(['status' => ReferralCommissionStatus::ReadyToPay->value])->save();
            $this->recordHistory($locked, $actor, 'ready_to_pay', ReferralCommissionStatus::Approved, ReferralCommissionStatus::ReadyToPay);

            return $locked->fresh();
        }));

        ActivityLogger::log('commission.ready_to_pay', 'Komisi referensi siap dibayarkan.', $result->application, [
            'commission_id' => $result->id,
        ]);

        return $result;
    }

    /**
     * Retired in Phase 2B: commissions may only become paid by completing a
     * payout batch through CommissionPayoutService, so every paid state is
     * backed by ledger rows. The signature is kept only so existing calls
     * fail loudly with guidance instead of silently bypassing the ledger.
     */
    public function markPaid(ReferralCommission $commission, User $actor, ?string $note = null): ReferralCommission
    {
        throw new RuntimeException('Pembayaran komisi dilakukan melalui penyelesaian batch payout (CommissionPayoutService), bukan penandaan manual per komisi.');
    }

    /**
     * Cancel a commission. $cancellationType is 'temporary' for recording
     * errors that may be corrected and reopened, or 'final' when the
     * commission is genuinely not entitled and must never return.
     */
    public function cancel(
        ReferralCommission $commission,
        User $actor,
        string $reason,
        string $cancellationType = self::CANCELLATION_TEMPORARY,
    ): ReferralCommission {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan komisi wajib diisi.');
        }

        if (! in_array($cancellationType, [self::CANCELLATION_TEMPORARY, self::CANCELLATION_FINAL], true)) {
            throw new RuntimeException('Jenis pembatalan komisi tidak valid.');
        }

        $result = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($commission, $actor, $reason, $cancellationType) {
            $locked = ReferralCommission::query()->lockForUpdate()->findOrFail($commission->id);

            if ($locked->status === ReferralCommissionStatus::Paid
                || $locked->status === ReferralCommissionStatus::Cancelled) {
                throw new RuntimeException('Komisi yang sudah dibayar atau dibatalkan tidak dapat dibatalkan lagi.');
            }

            $allocation = CommissionPayoutAllocation::query()
                ->where('commission_id', $locked->id)
                ->lockForUpdate()
                ->first();
            if ($allocation && in_array($allocation->state, [
                CommissionPayoutAllocation::STATE_RESERVED,
                CommissionPayoutAllocation::STATE_REVERSING,
            ], true)) {
                throw new RuntimeException('Komisi sedang berada dalam batch pembayaran dan tidak dapat dibatalkan sebelum batch ditangani.');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => ReferralCommissionStatus::Cancelled->value,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'cancellation_type' => $cancellationType,
            ])->save();

            $this->recordHistory($locked, $actor, 'cancelled_'.$cancellationType, $from, ReferralCommissionStatus::Cancelled, $reason, [
                'cancellation_type' => $cancellationType,
            ]);

            return [$locked->fresh(), $from];
        }));

        [$result, $fromStatus] = $result;
        ActivityLogger::log('commission.cancelled', 'Komisi referensi dibatalkan ('.$fromStatus->label().'): '.$reason, $result->application, [
            'commission_id' => $result->id,
            'from' => $fromStatus->value,
            'cancellation_type' => $cancellationType,
        ]);

        return $result;
    }

    /**
     * Reopen a temporarily cancelled commission back to pending_approval.
     * Only a different officer than the canceller may do this, finally
     * cancelled commissions can never reopen, and the reopened commission
     * always needs a fresh approval before use. With $refreshSnapshot the
     * identity snapshot is re-derived from the application (and the amount
     * refreshed only when the category changed), fully recorded in history.
     */
    public function reopen(
        ReferralCommission $commission,
        User $actor,
        string $reason,
        bool $refreshSnapshot = false,
    ): ReferralCommission {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembukaan kembali komisi wajib diisi.');
        }

        $result = $this->runRetryingTransactions(fn () => DB::transaction(function () use ($commission, $actor, $reason, $refreshSnapshot) {
            $locked = ReferralCommission::query()->lockForUpdate()->findOrFail($commission->id);

            if ($locked->status !== ReferralCommissionStatus::Cancelled) {
                throw new RuntimeException('Hanya komisi yang dibatalkan yang dapat dibuka kembali.');
            }

            // Legacy rows cancelled before cancellation types existed carry
            // NULL; they are treated as temporary recording errors.
            if ($locked->cancellation_type === self::CANCELLATION_FINAL) {
                throw new RuntimeException('Komisi yang dibatalkan final tidak dapat dibuka kembali.');
            }

            if ($locked->cancelled_by !== null && (int) $locked->cancelled_by === (int) $actor->id) {
                throw new RuntimeException('Pembukaan kembali komisi harus dilakukan petugas lain dari yang membatalkan.');
            }

            // A commission cancelled because the application's referer was
            // cleared must never be resurrected from its stale snapshot: the
            // application must currently carry a referrer. This also covers
            // ordinary temporary cancellations, whose applications still do.
            $currentApplication = $locked->application()->first();
            if (! $currentApplication || ! $currentApplication->hasReferrer()) {
                throw new RuntimeException('Referer pendaftaran tidak ditemukan; komisi tidak dapat dibuka kembali. Catat referer terlebih dahulu.');
            }

            $meta = [
                'refresh_snapshot' => $refreshSnapshot,
                'old_amount' => (int) $locked->amount,
                'old_referral_category_id' => $locked->referral_category_id,
            ];

            $locked->forceFill([
                'status' => ReferralCommissionStatus::PendingApproval->value,
                'approved_by' => null,
                'approved_at' => null,
                'cancelled_by' => null,
                'cancelled_at' => null,
                'cancellation_reason' => null,
                'cancellation_type' => null,
            ]);

            if ($refreshSnapshot) {
                $application = $locked->application()->first();
                if (! $application || ! $application->hasReferrer()) {
                    throw new RuntimeException('Snapshot referer pada pendaftaran tidak lengkap untuk disegarkan.');
                }

                $categoryChanged = $locked->referral_category_id !== null
                    && (int) $locked->referral_category_id !== (int) $application->referral_category_id;

                $locked->forceFill([
                    'referrer_id' => $application->referrer_id,
                    'referrer_name' => $application->referrer_name,
                    'referral_category_id' => $application->referral_category_id,
                    'referral_category_name' => $application->referral_category_name
                        ?? $application->referralCategory?->name,
                    'referrer_changed_by' => $actor->id,
                    'referrer_changed_at' => now(),
                ]);

                if ($categoryChanged) {
                    $rule = ReferralCommissionRule::findFor(
                        $application->admission_path_id,
                        $application->referral_category_id,
                    );
                    if (! $rule) {
                        throw new RuntimeException('Tidak ada aturan komisi aktif untuk kategori baru pada jalur pendaftaran ini.');
                    }

                    $locked->forceFill([
                        'amount' => $rule->amount,
                        'commission_rule_id' => $rule->id,
                    ]);
                }
            }

            $locked->save();

            $meta['new_amount'] = (int) $locked->amount;
            $meta['new_referral_category_id'] = $locked->referral_category_id;

            $this->recordHistory($locked, $actor, 'reopened', ReferralCommissionStatus::Cancelled, ReferralCommissionStatus::PendingApproval, $reason, $meta);

            return $locked->fresh();
        }));

        ActivityLogger::log('commission.reopened', 'Komisi referensi dibuka kembali untuk perbaikan: '.$reason, $result->application, [
            'commission_id' => $result->id,
        ]);

        return $result;
    }

    private function assertStatus(ReferralCommission $commission, ReferralCommissionStatus $from, string $verb): void
    {
        if ($commission->status !== $from) {
            throw new RuntimeException('Status komisi saat ini "'.$commission->status->label().'" tidak memungkinkan untuk '.$verb.'.');
        }
    }

    private function recordHistory(
        ReferralCommission $commission,
        ?User $actor,
        string $eventType,
        ?ReferralCommissionStatus $from,
        ReferralCommissionStatus $to,
        ?string $reason = null,
        array $meta = [],
    ): void {
        ReferralCommissionHistory::create([
            'referral_commission_id' => $commission->id,
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem',
            'event_type' => $eventType,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'reason' => $reason,
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
