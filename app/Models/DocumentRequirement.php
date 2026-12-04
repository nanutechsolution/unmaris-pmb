<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentRequirement extends Model
{
    protected $fillable = [
        'admission_period_id',
        'code',
        'name',
        'description',
        'is_required',
        'allowed_extensions',
        'max_size_kb',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'max_size_kb' => 'integer',
    ];

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /** @return array<int, string> */
    public function extensions(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($this->allowed_extensions)))));
    }

    public function acceptsExtension(string $extension): bool
    {
        return in_array(strtolower($extension), $this->extensions(), true);
    }
}
