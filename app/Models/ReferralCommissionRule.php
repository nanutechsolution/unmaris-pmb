<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Configured commission entitlement per admission path + referrer category.
 * Amounts live here only — never in code — and are snapshotted onto the
 * commission record when it is generated.
 */
class ReferralCommissionRule extends Model
{
    protected $fillable = [
        'admission_path_id',
        'referral_category_id',
        'amount',
        'is_active',
    ];

    protected $casts = [
        'amount' => 'integer',
        'is_active' => 'boolean',
    ];

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function referralCategory(): BelongsTo
    {
        return $this->belongsTo(ReferralCategory::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function findFor(?int $pathId, ?int $categoryId): ?self
    {
        if (! $pathId || ! $categoryId) {
            return null;
        }

        return static::query()
            ->active()
            ->where('admission_path_id', $pathId)
            ->where('referral_category_id', $categoryId)
            ->where('amount', '>', 0)
            ->first();
    }
}
