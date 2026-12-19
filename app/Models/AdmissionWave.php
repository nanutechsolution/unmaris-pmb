<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionWave extends Model
{
    protected $fillable = [
        'admission_period_id',
        'name',
        'registration_start',
        'registration_end',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'registration_start' => 'date',
        'registration_end' => 'date',
        'is_active' => 'boolean',
    ];

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('registration_start', '<=', now())
            ->whereDate('registration_end', '>=', now());
    }

    public function isOpen(): bool
    {
        return $this->is_active
            && $this->registration_start->lte(now()->startOfDay())
            && $this->registration_end->gte(now()->startOfDay());
    }
}
