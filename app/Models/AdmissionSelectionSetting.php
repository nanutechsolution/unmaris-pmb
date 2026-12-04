<?php

namespace App\Models;

use App\Enums\SelectionFlow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionSelectionSetting extends Model
{
    protected $fillable = [
        'admission_period_id',
        'admission_path_id',
        'selection_flow',
        'written_pass_enabled',
        'written_pass_score',
        'written_weight',
        'interview_weight',
    ];

    protected $casts = [
        'selection_flow' => SelectionFlow::class,
        'written_pass_enabled' => 'boolean',
        'written_pass_score' => 'decimal:2',
        'written_weight' => 'decimal:2',
        'interview_weight' => 'decimal:2',
    ];

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function isDefault(): bool
    {
        return $this->admission_path_id === null;
    }
}
