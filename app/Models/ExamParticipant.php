<?php

namespace App\Models;

use App\Enums\ExamParticipantStatus;
use App\Enums\ExamType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamParticipant extends Model
{
    protected $fillable = [
        'exam_session_id',
        'application_id',
        'exam_type',
        'status',
        'score',
        'assigned_by',
        'assigned_at',
        'checked_in_at',
        'checked_in_by',
        'replaced_by_id',
        'notes',
    ];

    protected $casts = [
        'exam_type' => ExamType::class,
        'status' => ExamParticipantStatus::class,
        'score' => 'decimal:2',
        'assigned_at' => 'datetime',
        'checked_in_at' => 'datetime',
    ];

    public function examSession(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(ExamParticipant::class, 'replaced_by_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ExamParticipantHistory::class)->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            ExamParticipantStatus::Scheduled->value,
            ExamParticipantStatus::Attended->value,
        ]);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }
}
