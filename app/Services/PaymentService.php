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
    public function __construct(private readonly WorkflowService $workflow) {}

    public function uploadProof(Application $application, array $data, UploadedFile $file): Payment
    {
        if (! $application->isSubmitted()) {
            throw new RuntimeException('Ajukan pendaftaran terlebih dahulu sebelum melakukan pembayaran.');
        }

        if ($application->isFinal()) {
            throw new RuntimeException('Pendaftaran sudah final. Bukti pembayaran tidak dapat diunggah lagi.');
        }

        $payment = $application->payment;
        if (! $payment) {
            throw new RuntimeException('Tagihan pembayaran belum tersedia. Hubungi panitia PMB.');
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
