<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionPeriod extends Model
{
    protected $fillable = [
        'academic_year_id',
        'name',
        'slug',
        'description',
        'registration_start',
        'registration_end',
        'announcement_date',
        'is_active',
    ];

    protected $casts = [
        'registration_start' => 'date',
        'registration_end' => 'date',
        'announcement_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function waves(): HasMany
    {
        return $this->hasMany(AdmissionWave::class)->orderBy('sort_order');
    }

    public function fees(): HasMany
    {
        return $this->hasMany(AdmissionFee::class);
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(AdmissionScheduleItem::class)->orderBy('sort_order');
    }

    public function selectionSettings(): HasMany
    {
        return $this->hasMany(AdmissionSelectionSetting::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function pathPrograms(): HasMany
    {
        return $this->hasMany(AdmissionPathProgram::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('registration_start', '<=', now())
            ->whereDate('registration_end', '>=', now());
    }

    /**
     * The period that should be shown to the public. The active academic year
     * always wins; within that year the open period is preferred, then the
     * flagged period, then the most recent one. When the active academic year
     * has no period yet, the historic fallback is kept so the site never goes
     * blank.
     */
    public static function current(): ?self
    {
        $activeYearId = AcademicYear::active()?->id;

        if ($activeYearId) {
            $period = static::resolveCurrent(
                static::query()->with('academicYear')->where('academic_year_id', $activeYearId),
            );

            if ($period) {
                return $period;
            }
        }

        return static::resolveCurrent(static::query()->with('academicYear'));
    }

    private static function resolveCurrent(Builder $query): ?self
    {
        return (clone $query)->open()->orderByDesc('registration_start')->first()
            ?? (clone $query)->where('is_active', true)->orderByDesc('registration_start')->first()
            ?? (clone $query)->orderByDesc('registration_start')->first();
    }

    /**
     * The wave currently open for registration, falling back to the first
     * active wave when no wave matches today's date.
     */
    public function activeWave(): ?AdmissionWave
    {
        return $this->waves()
            ->where('is_active', true)
            ->whereDate('registration_start', '<=', now())
            ->whereDate('registration_end', '>=', now())
            ->orderBy('sort_order')
            ->first()
            ?? $this->waves()->where('is_active', true)->orderBy('sort_order')->first();
    }

    public function isOpen(): bool
    {
        return $this->is_active
            && $this->registration_start->lte(now()->startOfDay())
            && $this->registration_end->gte(now()->startOfDay());
    }

    public function feeFor(AdmissionPath $path): ?AdmissionFee
    {
        return $this->fees()->where('admission_path_id', $path->id)->where('is_active', true)->first();
    }
}
