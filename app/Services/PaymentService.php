<?php

namespace App\Services;

use App\Enums\AssignmentTaskType;
use App\Enums\PaymentStatus;
use App\Enums\Permission;
use App\Enums\StatusStage;
use App\Models\Application;
use App\Models\Payment;
use App\Models\PaymentSubmission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private readonly WorkflowService $workflow,
        private readonly CommissionService $commissions,
    ) {}

    public function uploadProof(Application $application, array $data, UploadedFile $file): Payment
    {
        // The invoice is created when the applicant confirms stage 2, so the
        // proof may be uploaded before the final submission (which itself
        // requires a verified payment). Final applications stay locked.
        if ($application->isFinal()) {
            throw new RuntimeException('Pendaftaran sudah final. Bukti pembayaran tidak dapat diunggah lagi.');
        }

        $payment = $application->payment;
        if (! $payment) {
            throw new RuntimeException('Tagihan pembayaran belum tersedia. Selesaikan pilihan jalur dan program studi terlebih dahulu.');
        }

        $method = isset($data['payment_method_id'])
            ? \App\Models\PaymentMethod::query()->find($data['payment_method_id'])
            : null;

        if (! $method || ! $method->is_active || $method->is_cash) {
            throw new RuntimeException('Rekening tujuan transfer tidak aktif atau tidak tersedia. Pilih rekening transfer yang aktif.');
        }

        return DB::transaction(function () use ($application, $payment, $data, $file) {
            // Lock the payment row so two simultaneous uploads cannot both
            // pass the pending check and create duplicate submissions.
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status === PaymentStatus::Pending) {
                throw new RuntimeException('Bukti pembayaran sedang menunggu verifikasi. Anda dapat mengunggah ulang setelah panitia menolak bukti sebelumnya.');
            }

            if ($payment->status === PaymentStatus::Verified) {
                throw new RuntimeException('Pembayaran sudah terverifikasi. Gunakan mekanisme koreksi resmi melalui panitia.');
            }

            // Convert any legacy proof that predates versioning into version 1
            // without touching the stored file.
            $this->ensureLegacySubmission($payment);

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $path = $file->storeAs(
                'pmb/payments/'.$application->id,
                'bukti-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension,
                'local',
            );

            $version = ((int) $payment->submissions()->max('version_number')) + 1;

            $submission = PaymentSubmission::create([
                'application_id' => $application->id,
                'payment_id' => $payment->id,
                'version_number' => $version,
                'amount' => $payment->amount,
                'payment_method_id' => $data['payment_method_id'],
                'paid_at' => $data['paid_at'],
                'proof_path' => $path,
                'submitted_at' => now(),
                'status' => PaymentStatus::Pending,
                'rejection_reason' => null,
                'verified_at' => null,
                'verified_by' => null,
                'notes' => $data['notes'] ?? null,
            ]);

            $from = $payment->status;
            $this->mirrorSubmission($payment, $submission);

            // Never delete the previous proof file: it is part of the audit
            // history and is downloadable through the version route.

            $this->workflow->record(
                $application,
                StatusStage::Payment,
                $from->value,
                PaymentStatus::Pending->value,
                'Bukti pembayaran diunggah (versi '.$version.').',
                null,
                $payment->id,
                $submission->id,
            );
            $this->workflow->syncApplicationStatus($application);

            ActivityLogger::log('payment.proof_uploaded', 'Bukti pembayaran diunggah (versi '.$version.').', $application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
            ]);

            return $payment->fresh();
        });
    }

    public function verify(Payment $payment, User $actor, ?string $notes = null): Payment
    {
        if (! $actor->hasPermission(Permission::PaymentsVerify)
            || ! $actor->canPerformTask($payment->application, AssignmentTaskType::PaymentVerification)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk memverifikasi pembayaran ini.');
        }

        return DB::transaction(function () use ($payment, $actor, $notes) {
            $payment = $payment->fresh(['application.user']);
            $submission = $this->ensureLegacySubmission($payment);

            if (! $submission || ! $submission->hasProof()) {
                throw new RuntimeException('Bukti pembayaran belum diunggah.');
            }
            if ($submission->status !== PaymentStatus::Pending) {
                throw new RuntimeException('Pembayaran ini sudah diproses. Muat ulang halaman.');
            }

            $from = $payment->status;

            $submission->forceFill([
                'status' => PaymentStatus::Verified,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by' => $actor->id,
                'notes' => $notes,
            ])->save();

            $this->mirrorSubmission($payment, $submission);

            $this->workflow->record(
                $payment->application,
                StatusStage::Payment,
                $from->value,
                PaymentStatus::Verified->value,
                $notes,
                null,
                $payment->id,
                $submission->id,
            );

            $this->ensureReceipt($payment);
            $this->workflow->syncApplicationStatus($payment->application);

            $this->workflow->notify(
                $payment->application,
                'Pembayaran Terverifikasi',
                'Pembayaran pendaftaran Anda telah diverifikasi. Terima kasih.',
                route('camaba.pembayaran'),
            );

            ActivityLogger::log('payment.verified', 'Pembayaran diverifikasi.', $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
            ]);

            // Commission entitlement is born only now — after the payment is
            // verified — and only when a rule matches the referrer.
            $this->commissions->generateForApplication($payment->application->fresh());

            return $payment->fresh();
        });
    }

    public function reject(Payment $payment, User $actor, string $reason): Payment
    {
        if (! $actor->hasPermission(Permission::PaymentsReject)
            || ! $actor->canPerformTask($payment->application, AssignmentTaskType::PaymentVerification)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk menolak pembayaran ini.');
        }

        if (trim($reason) === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($payment, $actor, $reason) {
            $payment = $payment->fresh(['application.user']);
            $submission = $this->ensureLegacySubmission($payment);

            if (! $submission) {
                throw new RuntimeException('Bukti pembayaran belum diunggah.');
            }
            if ($submission->status !== PaymentStatus::Pending) {
                throw new RuntimeException('Pembayaran ini sudah diproses. Muat ulang halaman.');
            }

            $from = $payment->status;

            $submission->forceFill([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_at' => now(),
                'verified_by' => $actor->id,
            ])->save();

            $this->mirrorSubmission($payment, $submission);

            $this->workflow->record(
                $payment->application,
                StatusStage::Payment,
                $from->value,
                PaymentStatus::Rejected->value,
                $reason,
                null,
                $payment->id,
                $submission->id,
            );
            $this->workflow->syncApplicationStatus($payment->application);

            $this->workflow->notify(
                $payment->application,
                'Bukti Pembayaran Ditolak',
                'Bukti pembayaran Anda ditolak. Alasan: '.$reason,
                route('camaba.pembayaran'),
            );

            ActivityLogger::log('payment.rejected', 'Pembayaran ditolak: '.$reason, $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Official correction for an already verified payment. The verified
     * submission is not silently overwritten by an applicant; staff must state
     * a reason and the before/after values are written to the activity log.
     *
     * @param  array<string, mixed>  $changes
     */
    public function correctVerified(Payment $payment, User $actor, array $changes, string $reason): Payment
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan koreksi pembayaran wajib diisi.');
        }

        $allowed = ['amount', 'payment_method_id', 'paid_at', 'notes'];
        $changes = array_intersect_key($changes, array_flip($allowed));

        if ($changes === []) {
            throw new RuntimeException('Tidak ada data pembayaran yang diubah.');
        }

        return DB::transaction(function () use ($payment, $changes, $reason) {
            $payment = $payment->fresh(['application']);
            $submission = $this->ensureLegacySubmission($payment);

            if (! $submission || $submission->status !== PaymentStatus::Verified) {
                throw new RuntimeException('Hanya pembayaran terverifikasi yang dapat dikoreksi melalui mekanisme ini.');
            }

            $before = $submission->only(array_keys($changes));
            $submission->forceFill($changes)->save();
            $this->mirrorSubmission($payment, $submission);

            $this->workflow->record(
                $payment->application,
                StatusStage::Payment,
                PaymentStatus::Verified->value,
                PaymentStatus::Verified->value,
                'Koreksi pembayaran terverifikasi: '.$reason,
                null,
                $payment->id,
                $submission->id,
            );

            ActivityLogger::log('payment.corrected', 'Koreksi pembayaran: '.$reason, $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
                'before' => $before,
                'after' => $submission->only(array_keys($changes)),
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Record an in-person cash payment directly as verified. The amount is
     * always the official invoice amount — never a frontend-supplied value
     * — and the transaction gets the next submission version plus an
     * official receipt number, exactly like a verified transfer.
     *
     * @param  array<string, mixed>  $data  paid_at (datetime), notes (optional)
     */
    public function recordCash(Payment $payment, User $officer, array $data): Payment
    {
        if (! $officer->hasPermission(Permission::PaymentsVerify)
            || ! $officer->canPerformTask($payment->application, AssignmentTaskType::PaymentVerification)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk mencatat pembayaran tunai.');
        }

        return DB::transaction(function () use ($payment, $officer, $data) {
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $payment->loadMissing('application.user');

            if ($payment->status === PaymentStatus::Verified) {
                throw new RuntimeException('Tagihan ini sudah lunas dan tidak dapat dicatat dua kali.');
            }
            if ($payment->status === PaymentStatus::Pending) {
                throw new RuntimeException('Bukti transfer sedang menunggu verifikasi. Putuskan verifikasi transfer terlebih dahulu sebelum mencatat pembayaran tunai.');
            }
            if (isset($data['amount']) && (string) $data['amount'] !== ''
                && bccomp((string) $data['amount'], (string) $payment->amount, 2) !== 0) {
                throw new RuntimeException('Nominal pembayaran tunai tidak sesuai dengan tagihan resmi.');
            }

            $cashMethod = \App\Models\PaymentMethod::cash()->first();
            if (! $cashMethod) {
                throw new RuntimeException('Metode pembayaran tunai belum aktif atau belum dikonfigurasi. Hubungi administrator.');
            }

            $paidAt = isset($data['paid_at']) && $data['paid_at'] !== ''
                ? \Carbon\Carbon::parse($data['paid_at'])
                : now();
            if ($paidAt->isFuture()) {
                throw new RuntimeException('Tanggal pembayaran tunai tidak boleh berada di masa depan.');
            }

            $this->ensureLegacySubmission($payment);

            $version = ((int) $payment->submissions()->max('version_number')) + 1;
            $note = trim((string) ($data['notes'] ?? ''));
            $submission = PaymentSubmission::create([
                'application_id' => $payment->application_id,
                'payment_id' => $payment->id,
                'version_number' => $version,
                'amount' => $payment->amount,
                'payment_method_id' => $cashMethod->id,
                'paid_at' => $paidAt,
                'proof_path' => null,
                'submitted_at' => now(),
                'status' => PaymentStatus::Verified,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by' => $officer->id,
                'notes' => 'Pembayaran tunai diterima oleh '.$officer->name.($note !== '' ? '. '.$note : ''),
            ]);

            $from = $payment->status;
            $this->mirrorSubmission($payment, $submission);
            $this->ensureReceipt($payment);

            $this->workflow->record(
                $payment->application,
                StatusStage::Payment,
                $from->value,
                PaymentStatus::Verified->value,
                'Pembayaran tunai dicatat petugas '.$officer->name.'. Kuitansi '.$payment->receipt_number.'.',
                null,
                $payment->id,
                $submission->id,
            );
            $this->workflow->syncApplicationStatus($payment->application);

            $this->workflow->notify(
                $payment->application,
                'Pembayaran Terverifikasi',
                'Pembayaran tunai pendaftaran Anda telah dicatat dan terverifikasi. Kuitansi '.$payment->receipt_number.' tersedia untuk diunduh.',
                route('camaba.pembayaran'),
            );

            ActivityLogger::log('payment.cash_recorded', 'Pembayaran tunai dicatat petugas '.$officer->name.'. Kuitansi '.$payment->receipt_number.'.', $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
                'receipt_number' => $payment->receipt_number,
                'amount' => (float) $payment->amount,
            ]);

            $this->commissions->generateForApplication($payment->application->fresh());

            return $payment->fresh();
        });
    }

    /**
     * Attach the applicant's scan/photo of an officer-issued, wet-stamped
     * cash receipt. The payment is already verified when the officer records
     * cash, so this upload is supplementary proof kept as a new submission
     * version without altering the status, amount, date, or receipt number.
     */
    public function attachCashReceiptProof(Payment $payment, User $actor, UploadedFile $file): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $file) {
            $payment = Payment::query()
                ->with(['application', 'method'])
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $payment->application?->user_id !== (int) $actor->id) {
                throw new RuntimeException('Hanya pendaftar pemilik tagihan yang dapat mengunggah bukti kuitansi tunai.');
            }

            $submission = $payment->activeSubmission ?: $this->ensureLegacySubmission($payment);

            if ($payment->status !== PaymentStatus::Verified
                || ! $payment->method?->is_cash
                || ! $submission) {
                throw new RuntimeException('Bukti kuitansi tunai hanya dapat diunggah untuk pembayaran tunai yang sudah dicatat panitia.');
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
                throw new RuntimeException('Bukti kuitansi tunai harus berupa JPG, PNG, atau PDF.');
            }

            $path = $file->storeAs(
                'pmb/payments/'.$payment->application_id,
                'kuitansi-tunai-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension,
                'local',
            );

            $version = ((int) $payment->submissions()->max('version_number')) + 1;

            $attachment = PaymentSubmission::create([
                'application_id' => $payment->application_id,
                'payment_id' => $payment->id,
                'version_number' => $version,
                'amount' => $payment->amount,
                'payment_method_id' => $payment->payment_method_id,
                'paid_at' => $payment->paid_at,
                'proof_path' => $path,
                'submitted_at' => $submission->submitted_at ?? now(),
                'status' => PaymentStatus::Verified,
                'rejection_reason' => null,
                'verified_at' => $submission->verified_at ?? now(),
                'verified_by' => $submission->verified_by,
                'notes' => 'Unggah bukti kuitansi tunai cap basah oleh pendaftar.',
            ]);

            $this->mirrorSubmission($payment, $attachment);

            ActivityLogger::log('payment.cash_receipt_uploaded', 'Bukti kuitansi tunai cap basah diunggah pendaftar.', $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $attachment->id,
                'receipt_number' => $payment->receipt_number,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Cancel a confirmed cash payment with an audited reason. The verified
     * submission is kept in history as rejected; an unpaid referral
     * commission generated from it is cancelled alongside.
     */
    public function cancelCashPayment(Payment $payment, User $actor, string $reason): Payment
    {
        if (trim($reason) === '') {
            throw new RuntimeException('Alasan pembatalan pembayaran tunai wajib diisi.');
        }

        if (! $actor->hasPermission(Permission::PaymentsVerify)
            || ! $actor->canPerformTask($payment->application, AssignmentTaskType::PaymentVerification)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk membatalkan pembayaran tunai.');
        }

        return DB::transaction(function () use ($payment, $actor, $reason) {
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $payment->loadMissing(['application.user', 'activeSubmission']);

            $submission = $payment->activeSubmission
                ?? $this->ensureLegacySubmission($payment);

            if (! $submission || $submission->status !== PaymentStatus::Verified || ! $submission->method?->is_cash) {
                throw new RuntimeException('Hanya pembayaran tunai terverifikasi yang dapat dibatalkan melalui mekanisme ini.');
            }

            $commission = $payment->application->referralCommission;
            if ($commission && $commission->status === \App\Enums\ReferralCommissionStatus::Paid) {
                throw new RuntimeException('Komisi referral sudah dibayarkan. Selesaikan koreksi komisi terlebih dahulu sebelum membatalkan pembayaran.');
            }

            if ($commission) {
                $this->commissions->cancel($commission, $actor, 'Pembayaran tunai dibatalkan: '.$reason);
            }

            $submission->forceFill([
                'status' => PaymentStatus::Rejected,
                'rejection_reason' => 'Dibatalkan petugas: '.$reason,
                'verified_by' => $actor->id,
            ])->save();
            $this->mirrorSubmission($payment, $submission);

            $this->workflow->record(
                $payment->application,
                StatusStage::Payment,
                PaymentStatus::Verified->value,
                PaymentStatus::Rejected->value,
                'Pembayaran tunai dibatalkan: '.$reason,
                null,
                $payment->id,
                $submission->id,
            );
            $this->workflow->syncApplicationStatus($payment->application);

            $this->workflow->notify(
                $payment->application,
                'Pembayaran Dibatalkan',
                'Pencatatan pembayaran tunai Anda dibatalkan oleh panitia. Alasan: '.$reason.' Hubungi panitia untuk menyelesaikan pembayaran.',
                route('camaba.pembayaran'),
            );

            ActivityLogger::log('payment.cash_cancelled', 'Pembayaran tunai dibatalkan: '.$reason, $payment->application, [
                'payment_id' => $payment->id,
                'payment_submission_id' => $submission->id,
                'receipt_number' => $payment->receipt_number,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Issue the official receipt number once, the first time a payment
     * becomes verified (transfer or cash). Numbers are never reissued.
     */
    private function ensureReceipt(Payment $payment): void
    {
        if (filled($payment->receipt_number)) {
            return;
        }

        do {
            $number = 'KW-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Payment::query()->where('receipt_number', $number)->exists());

        $payment->forceFill([
            'receipt_number' => $number,
            'receipt_issued_at' => now(),
        ])->save();
    }

    /**
     * Create version 1 for a payment that only has the flat legacy columns.
     * No file is moved or deleted.
     */
    public function ensureLegacySubmission(Payment $payment): ?PaymentSubmission
    {
        $payment = $payment->fresh();

        if ($payment->active_submission_id) {
            $active = PaymentSubmission::find($payment->active_submission_id);

            if ($active) {
                return $active;
            }
        }

        if (! $payment->proof_path && $payment->status === PaymentStatus::Unpaid && ! $payment->rejection_reason) {
            return null;
        }

        $submission = PaymentSubmission::create([
            'application_id' => $payment->application_id,
            'payment_id' => $payment->id,
            'version_number' => 1,
            'amount' => $payment->amount,
            'payment_method_id' => $payment->payment_method_id,
            'paid_at' => $payment->paid_at,
            'proof_path' => $payment->proof_path,
            'submitted_at' => $payment->paid_at?->copy()->startOfDay() ?? $payment->created_at ?? now(),
            'status' => $payment->status,
            'rejection_reason' => $payment->rejection_reason,
            'verified_at' => $payment->verified_at,
            'verified_by' => $payment->verified_by,
            'notes' => null,
        ]);

        $payment->forceFill(['active_submission_id' => $submission->id])->save();

        return $submission;
    }

    /**
     * Keep the payments table as a fast mirror of the active submission so
     * existing dashboards, filters, and reports keep working unchanged.
     */
    private function mirrorSubmission(Payment $payment, PaymentSubmission $submission): void
    {
        $payment->forceFill([
            'active_submission_id' => $submission->id,
            'payment_method_id' => $submission->payment_method_id,
            'proof_path' => $submission->proof_path,
            'paid_at' => $submission->paid_at,
            'status' => $submission->status,
            'rejection_reason' => $submission->rejection_reason,
            'verified_at' => $submission->verified_at,
            'verified_by' => $submission->verified_by,
        ])->save();
    }
}
