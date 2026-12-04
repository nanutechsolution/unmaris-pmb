<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Committee extends Model
{
    protected $fillable = [
        'academic_year_id',
        'name',
        'description',
        'decree_number',
        'decree_date',
        'is_active',
        'archived_at',
    ];

    protected $casts = [
        'decree_date' => 'date',
        'is_active' => 'boolean',
        'archived_at' => 'datetime',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(CommitteeMember::class)->orderBy('id');
    }

    public function activeMembers(): HasMany
    {
        return $this->members()->where('status', 'active');
    }

    public function decrees(): HasMany
    {
        return $this->hasMany(CommitteeDecree::class)->orderByDesc('issued_at')->orderByDesc('id');
    }

    public function latestDecree(): HasOne
    {
        return $this->hasOne(CommitteeDecree::class)->latestOfMany('id');
    }

    public function scopeForYear(Builder $query, ?int $academicYearId): Builder
    {
        return $query->when($academicYearId, fn (Builder $query) => $query->where('academic_year_id', $academicYearId));
    }

    public function isDraft(): bool
    {
        return ! $this->is_active;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
