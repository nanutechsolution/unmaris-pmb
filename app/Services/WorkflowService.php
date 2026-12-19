<?php

namespace App\Services;

use App\Enums\StatusStage;
use App\Models\Application;
use App\Models\StatusHistory;
use App\Notifications\ApplicationStatusNotification;

class WorkflowService
{
    public function record(
        Application $application,
        StatusStage $stage,
        ?string $from,
        string $to,
        ?string $notes = null,
        ?int $documentId = null,
        ?int $paymentId = null,
        ?int $paymentSubmissionId = null,
        ?int $documentVersionId = null,
    ): StatusHistory {
        return StatusHistory::create([
            'application_id' => $application->id,
            'stage' => $stage->value,
            'application_document_id' => $documentId,
            'application_document_version_id' => $documentVersionId,
            'payment_id' => $paymentId,
            'payment_submission_id' => $paymentSubmissionId,
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'actor_id' => auth()->id(),
            'created_at' => now(),
        ]);
    }

    public function notify(Application $application, string $title, string $message, ?string $url = null): void
    {
        $user = $application->user;

        if (! $user) {
            return;
        }

        $url ??= route('camaba.dashboard');

        $user->notify(new ApplicationStatusNotification($title, $message, $url));

        app(WhatsAppNotificationService::class)->sendToUser($user, $title, $message, $url);
    }

    /**
     * Recompute the overall application status after payment/document changes.
     * Must be called inside an existing transaction.
     */
    public function syncApplicationStatus(Application $application): Application
    {
        $application->refresh()->load(['payment', 'documents.requirement', 'user']);

        if ($application->isFinal() || $application->status->value === \App\Enums\ApplicationStatus::Draft->value) {
            return $application;
        }

        $from = $application->status;

        if ($application->readyForVerification()) {
            $application->forceFill([
                'status' => \App\Enums\ApplicationStatus::Verified,
                'verified_at' => $application->verified_at ?? now(),
                'verified_by' => $application->verified_by ?? auth()->id(),
                'revision_notes' => null,
            ])->save();

            if ($from !== \App\Enums\ApplicationStatus::Verified) {
                $this->record($application, StatusStage::Application, $from->value, \App\Enums\ApplicationStatus::Verified->value, 'Seluruh pembayaran dan dokumen telah diverifikasi.');
                $this->notify($application, 'Pendaftaran Terverifikasi', 'Pembayaran dan dokumen Anda telah diverifikasi. Pendaftaran Anda masuk tahap seleksi.', route('camaba.dashboard'));
            }

            return $application;
        }

        if ($application->hasRejectedDocuments() || $application->payment?->status === \App\Enums\PaymentStatus::Rejected) {
            if ($from !== \App\Enums\ApplicationStatus::NeedsRevision) {
                $application->forceFill([
                    'status' => \App\Enums\ApplicationStatus::NeedsRevision,
                    'revision_notes' => $application->revision_notes ?: 'Terdapat dokumen atau pembayaran yang perlu diperbaiki.',
                ])->save();
                $this->record($application, StatusStage::Application, $from->value, \App\Enums\ApplicationStatus::NeedsRevision->value, 'Pendaftar perlu memperbaiki berkas/pembayaran.');
            }

            return $application;
        }

        if (in_array($from, [\App\Enums\ApplicationStatus::Submitted, \App\Enums\ApplicationStatus::NeedsRevision, \App\Enums\ApplicationStatus::UnderReview], true)) {
            if ($application->payment?->status === \App\Enums\PaymentStatus::Pending || $application->documents()->where('status', 'pending')->exists()) {
                if ($from !== \App\Enums\ApplicationStatus::UnderReview) {
                    $application->forceFill(['status' => \App\Enums\ApplicationStatus::UnderReview])->save();
                    $this->record($application, StatusStage::Application, $from->value, \App\Enums\ApplicationStatus::UnderReview->value, 'Verifikasi administrasi sedang berlangsung.');
                }
            }
        }

        return $application;
    }
}
