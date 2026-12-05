<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One commission line inside a payout batch. Amount and referrer name are
 * snapshots frozen when the item is created; paid items never change.
 */
class CommissionPayoutItem extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PAID = 'paid';

    public const STATUS_RELEASED = 'released';

    protected $fillable = [
        'payout_id',
        'commission_id',
        'referrer_id',
        'referrer_name_snapshot',
        'payout_kind',
        'amount',
        'previous_commission_status',
        'status',
        'reverses_item_id',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    public function payout(): BelongsTo
    {
        return $this->belongsTo(CommissionPayout::class, 'payout_id');
    }

    public function commission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class, 'commission_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Referrer::class);
    }

    public function reversesItem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_item_id');
    }

    public function reversalItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'reverses_item_id');
    }
}
