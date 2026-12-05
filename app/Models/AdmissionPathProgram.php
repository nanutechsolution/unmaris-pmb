<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Availability of a study program on an admission path within a period.
 * Admins configure this per period; the applicant-facing choices are
 * validated against it in the backend.
 */
class AdmissionPathProgram extends Model
{
    protected $fillable = [
        'admission_period_id',
        'admission_path_id',
        'study_program_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('studyProgram', fn (Builder $program) => $program->where('is_active', true))
            ->whereHas('admissionPath', fn (Builder $path) => $path->where('is_active', true));
    }
}
