<?php

namespace App\Models;

use App\Enums\SelectionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelectionResult extends Model
{
    protected $fillable = [
        'application_id',
        'written_score',
        'interview_score',
        'final_score',
        'status',
        'decision_notes',
        'decided_by',
        'decided_at',
        'announced_at',
        'announced_by',
    ];

    protected $casts = [
        'status' => SelectionStatus::class,
        'written_score' => 'decimal:2',
        'interview_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'decided_at' => 'datetime',
        'announced_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function announcer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'announced_by');
    }

    public function isAnnounced(): bool
    {
        return $this->announced_at !== null;
    }
}
