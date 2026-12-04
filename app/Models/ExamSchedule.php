<?php

namespace App\Models;

use App\Enums\ExamScheduleStatus;
use App\Enums\ExamType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ExamSchedule extends Model
{
    protected $fillable = [
        'admission_period_id',
        'admission_wave_id',
        'admission_path_id',
        'exam_type',
        'title',
        'exam_date',
        'instructions',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'exam_type' => ExamType::class,
        'exam_date' => 'date',
        'status' => ExamScheduleStatus::class,
    ];

    public function admissionPeriod(): BelongsTo
    {
        return $this->belongsTo(AdmissionPeriod::class);
    }

    public function admissionWave(): BelongsTo
    {
        return $this->belongsTo(AdmissionWave::class);
    }

    public function admissionPath(): BelongsTo
    {
        return $this->belongsTo(AdmissionPath::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ExamSession::class)->orderBy('sort_order')->orderBy('start_time');
    }

    public function participants(): HasManyThrough
    {
        return $this->hasManyThrough(
            ExamParticipant::class,
            ExamSession::class,
            'exam_schedule_id',
            'exam_session_id',
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ExamScheduleStatus::Published->value);
    }

    public function scopeForPeriod(Builder $query, ?int $periodId): Builder
    {
        return $periodId ? $query->where('admission_period_id', $periodId) : $query;
    }

    public function isPublished(): bool
    {
        return $this->status === ExamScheduleStatus::Published;
    }

    public function isCancelled(): bool
    {
        return $this->status === ExamScheduleStatus::Cancelled;
    }

    public function isDraft(): bool
    {
        return $this->status === ExamScheduleStatus::Draft;
    }

    public function totalCapacity(): int
    {
        return (int) $this->sessions()->where('status', 'active')->sum('capacity');
    }
}
