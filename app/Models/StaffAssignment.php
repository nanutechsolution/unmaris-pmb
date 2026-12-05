<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentTaskType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAssignment extends Model
{
    protected $fillable = [
        'user_id',
        'application_id',
        'task_type',
        'status',
        'assigned_by',
        'assigned_at',
        'due_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'task_type' => AssignmentTaskType::class,
        'status' => AssignmentStatus::class,
        'assigned_at' => 'datetime',
        'due_at' => 'date',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            AssignmentStatus::Assigned->value,
            AssignmentStatus::InProgress->value,
        ]);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}
