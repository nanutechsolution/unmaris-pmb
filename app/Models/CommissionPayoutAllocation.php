<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Operational projection of a commission's current payout position.
 * Rebuildable from the payout ledger; never a financial source of truth.
 */
class CommissionPayoutAllocation extends Model
{
    public const STATE_UNASSIGNED = 'unassigned';

    public const STATE_RESERVED = 'reserved';

    public const STATE_PAID = 'paid';

    public const STATE_REVERSING = 'reversing';

    public const STATE_PAID_LEGACY = 'paid_legacy';

    protected $primaryKey = 'commission_id';

    public $incrementing = false;

    protected $fillable = [
        'commission_id',
        'current_payout_item_id',
        'pending_reversal_item_id',
        'state',
        'is_anomalous',
        'anomaly_note',
    ];

    protected $casts = [
        'is_anomalous' => 'boolean',
    ];

    public function commission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class, 'commission_id');
    }

    public function currentItem(): BelongsTo
    {
        return $this->belongsTo(CommissionPayoutItem::class, 'current_payout_item_id');
    }

    public function pendingReversalItem(): BelongsTo
    {
        return $this->belongsTo(CommissionPayoutItem::class, 'pending_reversal_item_id');
    }
}
