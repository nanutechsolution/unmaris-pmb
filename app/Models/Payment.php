<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'application_id',
        'active_submission_id',
        'invoice_number',
        'receipt_number',
        'receipt_issued_at',
        'amount',
        'payment_method_id',
        'proof_path',
        'paid_at',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'status' => PaymentStatus::class,
        'amount' => 'decimal:2',
        'paid_at' => 'date',
        'verified_at' => 'datetime',
        'receipt_issued_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function activeSubmission(): BelongsTo
    {
        return $this->belongsTo(PaymentSubmission::class, 'active_submission_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->orderByDesc('version_number');
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function hasProof(): bool
    {
        return filled($this->proof_path);
    }

    public function canBeVerified(): bool
    {
        return $this->status->canBeVerified() && $this->hasProof();
    }
}
