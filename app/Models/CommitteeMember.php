<?php

namespace App\Models;

use App\Enums\CommitteeMemberStatus;
use App\Enums\CommitteePosition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeMember extends Model
{
    protected $fillable = [
        'committee_id',
        'user_id',
        'active_user_id',
        'position',
        'status',
        'joined_at',
        'ended_at',
        'notes',
    ];

    protected $casts = [
        'position' => CommitteePosition::class,
        'status' => CommitteeMemberStatus::class,
        'joined_at' => 'date',
        'ended_at' => 'date',
    ];

    protected static function booted(): void
    {
        // active_user_id acts as a nullable partial-unique key: only the
        // current assignment fills it, so one user may rejoin later while the
        // previous ended rows keep their history.
        static::saving(function (CommitteeMember $member) {
            $member->active_user_id = $member->status === CommitteeMemberStatus::Active
                ? $member->user_id
                : null;
        });
    }

    public function committee(): BelongsTo
    {
        return $this->belongsTo(Committee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CommitteeMemberStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === CommitteeMemberStatus::Active;
    }

    /**
     * End the assignment without deleting it so the history stays intact.
     */
    public function end(): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->forceFill([
            'status' => CommitteeMemberStatus::Ended,
            'ended_at' => now()->toDateString(),
        ])->save();
    }
}
