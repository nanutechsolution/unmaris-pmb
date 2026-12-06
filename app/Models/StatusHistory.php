<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SelectionStatus;
use App\Enums\StatusStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'application_id',
        'stage',
        'application_document_id',
        'application_document_version_id',
        'payment_id',
        'payment_submission_id',
        'from_status',
        'to_status',
        'notes',
        'actor_id',
        'created_at',
    ];

    protected $casts = [
        'stage' => StatusStage::class,
        'created_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'application_document_id');
    }

    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocumentVersion::class, 'application_document_version_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function paymentSubmission(): BelongsTo
    {
        return $this->belongsTo(PaymentSubmission::class, 'payment_submission_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Applicant-facing human label for the status this entry moved to.
     * The stored enum value is never shown raw to applicants, and the
     * free-text officer notes are deliberately not part of this label:
     * internal correction/verification notes must never leak into the
     * applicant portal through the history (rejection reasons the
     * applicant should act on are shown on the payment/document pages
     * and in notifications instead).
     */
    public function applicantStatusLabel(): string
    {
        return match ($this->stage) {
            StatusStage::Application => ApplicationStatus::tryFrom((string) $this->to_status)?->label(),
            StatusStage::Payment => PaymentStatus::tryFrom((string) $this->to_status)?->label(),
            StatusStage::Document => DocumentStatus::tryFrom((string) $this->to_status)?->label(),
            StatusStage::Selection => SelectionStatus::tryFrom((string) $this->to_status)?->label(),
            default => null,
        } ?? 'Status diperbarui';
    }
}
