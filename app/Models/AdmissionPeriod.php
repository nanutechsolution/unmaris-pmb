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

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereDate('registration_start', '<=', now())
            ->whereDate('registration_end', '>=', now());
    }

    public static function current(): ?self
    {
        return static::query()
            ->with('academicYear')
            ->open()
            ->orderByDesc('registration_start')
            ->first()
            ?? static::query()->with('academicYear')->where('is_active', true)->orderByDesc('registration_start')->first();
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
