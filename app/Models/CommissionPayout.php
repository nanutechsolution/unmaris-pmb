<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single payout batch for exactly one referrer (Phase 2A ledger).
 * Rows are written only by CommissionPayoutService; paid rows are
 * immutable financial history.
 */
class CommissionPayout extends Model
{
    public const KIND_PAYMENT = 'payment';

    public const KIND_REVERSAL = 'reversal';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'payout_number',
        'referrer_id',
        'referrer_name_snapshot',
        'kind',
        'reverses_payout_id',
        'status',
        'payment_method_id',
        'payment_method_name_snapshot',
        'total_amount',
        'item_count',
        'is_legacy',
        'paid_at',
        'paid_by',
        'transaction_reference',
        'proof_path',
        'paid_note',
        'correction_reason',
        'created_by',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'total_amount' => 'integer',
        'item_count' => 'integer',
        'is_legacy' => 'boolean',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Referrer::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function reversesPayout(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_payout_id');
    }

    public function reversalPayouts(): HasMany
    {
        return $this->hasMany(self::class, 'reverses_payout_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CommissionPayoutItem::class, 'payout_id');
    }
}
