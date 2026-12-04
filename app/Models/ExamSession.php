<?php

namespace App\Models;

use App\Enums\ExamSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    protected $fillable = [
        'exam_schedule_id',
        'name',
        'start_time',
        'end_time',
        'location',
        'building',
        'room',
        'capacity',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'sort_order' => 'integer',
        'status' => ExamSessionStatus::class,
    ];

    public function examSchedule(): BelongsTo
    {
        return $this->belongsTo(ExamSchedule::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ExamParticipant::class);
    }

    public function activeParticipants(): HasMany
    {
        return $this->hasMany(ExamParticipant::class)
            ->whereIn('status', ['scheduled', 'attended']);
    }

    public function isActive(): bool
    {
        return $this->status === ExamSessionStatus::Active;
    }

    public function hasCapacity(): bool
    {
        return $this->capacity === null || $this->activeParticipants()->count() < $this->capacity;
    }

    public function remainingCapacity(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->activeParticipants()->count());
    }

    public function timeRange(): string
    {
        return substr((string) $this->start_time, 0, 5).'–'.substr((string) $this->end_time, 0, 5);
    }
}
