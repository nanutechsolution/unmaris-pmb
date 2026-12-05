<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionPath extends Model
{
    protected $fillable = ['code', 'name', 'description', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(AdmissionFee::class);
    }

    public function selectionSettings(): HasMany
    {
        return $this->hasMany(AdmissionSelectionSetting::class);
    }

    public function pathPrograms(): HasMany
    {
        return $this->hasMany(AdmissionPathProgram::class);
    }

    public function commissionRules(): HasMany
    {
        return $this->hasMany(ReferralCommissionRule::class);
    }

    public function examSchedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
