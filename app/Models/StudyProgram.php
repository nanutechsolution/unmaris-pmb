<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyProgram extends Model
{
    protected $fillable = [
        'code',
        'name',
        'degree',
        'faculty',
        'accreditation',
        'quota',
        'tuition_fee',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'quota' => 'integer',
        'tuition_fee' => 'decimal:2',
    ];

    public function firstChoiceApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'study_program_choice_1_id');
    }

    public function secondChoiceApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'study_program_choice_2_id');
    }

    public function acceptedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'accepted_study_program_id');
    }

    public function pathPrograms(): HasMany
    {
        return $this->hasMany(AdmissionPathProgram::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function label(): string
    {
        return "{$this->name} ({$this->degree})";
    }
}
