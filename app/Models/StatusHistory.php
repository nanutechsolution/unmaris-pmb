<?php

namespace App\Models;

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
}
