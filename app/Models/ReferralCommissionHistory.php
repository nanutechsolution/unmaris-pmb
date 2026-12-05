<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit trail of a commission's lifecycle. Rows are written by
 * CommissionService / ReferrerLinkService inside the same transaction as
 * the state change they describe; they are never updated or deleted.
 */
class ReferralCommissionHistory extends Model
{
    protected $fillable = [
        'referral_commission_id',
        'actor_id',
        'actor_name',
        'event_type',
        'from_status',
        'to_status',
        'reason',
        'meta',
        'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    public function commission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class, 'referral_commission_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
