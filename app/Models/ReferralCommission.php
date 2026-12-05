<?php

namespace App\Models;

use App\Enums\ReferralCommissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A single commission entitlement born from a verified registration
 * payment. Amount/name/category are snapshots taken at generation time so
 * later master-data or rule changes never rewrite history. The unique
 * application_id guarantees one commission per registration.
 */
class ReferralCommission extends Model
{
    protected $fillable = [
        'application_id',
        'referrer_id',
        'commission_rule_id',
        'payment_id',
        'admission_path_id',
        'referral_category_id',
        'referrer_name',
        'referral_category_name',
        'amount',
        'approved_by',
        'approved_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'cancellation_type',
        'referrer_changed_by',
        'referrer_changed_at',
    ];

    protected $casts = [
        'status' => ReferralCommissionStatus::class,
        'amount' => 'integer',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'referrer_changed_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function referralCategory(): BelongsTo
    {
        return $this->belongsTo(ReferralCategory::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Referrer::class);
    }

    public function commissionRule(): BelongsTo
    {
        return $this->belongsTo(ReferralCommissionRule::class);
    }

    public function referrerChanger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_changed_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ReferralCommissionHistory::class, 'referral_commission_id')->latest('id');
    }

    public function payoutAllocation(): HasOne
    {
        return $this->hasOne(CommissionPayoutAllocation::class, 'commission_id');
    }

    public function payoutItems(): HasMany
    {
        return $this->hasMany(CommissionPayoutItem::class, 'commission_id');
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        return $query->whereHas('application', fn (Builder $application) => $application->visibleTo($user));
    }
}
