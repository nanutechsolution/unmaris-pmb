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
        'is_public_contact',
        'joined_at',
        'ended_at',
        'notes',
    ];

    protected $casts = [
        'position' => CommitteePosition::class,
        'status' => CommitteeMemberStatus::class,
        'is_public_contact' => 'boolean',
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

    public function scopePublicContact(Builder $query): Builder
    {
        return $query->where('is_public_contact', true)->where('status', CommitteeMemberStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === CommitteeMemberStatus::Active;
    }

    /**
     * The WhatsApp number in the 62-prefixed form expected by wa.me. Returns
     * null when the linked user has no usable number.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->user?->nomor_hp) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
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
