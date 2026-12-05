<?php

namespace App\Models;

use App\Support\ReferrerIdentity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Centralized master record for a person who refers applicants.
 *
 * Masters are the operational identity used for linking and future payout
 * batches; historical applications/commissions keep their own snapshot
 * fields, which are never rewritten when a master changes.
 */
class Referrer extends Model
{
    protected $fillable = [
        'referral_category_id',
        'name',
        'internal_id',
        'phone',
        'email',
        'is_internal',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function referralCategory(): BelongsTo
    {
        return $this->belongsTo(ReferralCategory::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(CommissionPayout::class);
    }

    public function linkReviews(): HasMany
    {
        return $this->hasMany(ReferrerLinkReview::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeWithNormalizedInternalId(Builder $query, string $internalId): Builder
    {
        $normalized = ReferrerIdentity::normalizeInternalId($internalId);

        return $query->whereRaw(
            "UPPER(REPLACE(REPLACE(REPLACE(TRIM(internal_id), ' ', ''), '-', ''), CHAR(9), '')) = ?",
            [$normalized],
        );
    }
}
