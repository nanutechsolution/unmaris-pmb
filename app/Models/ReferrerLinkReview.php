<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per officer decision in the legacy referrer mapping queue
 * (linked, created-and-linked, skipped-unlinked, corrected). Append-only:
 * the latest row for an application describes its current mapping state.
 */
class ReferrerLinkReview extends Model
{
    public const ACTION_LINKED = 'linked';

    public const ACTION_CREATED_AND_LINKED = 'created_and_linked';

    public const ACTION_SKIPPED_UNLINKED = 'skipped_unlinked';

    public const ACTION_CORRECTED = 'corrected';

    protected $fillable = [
        'application_id',
        'referrer_id',
        'action',
        'actor_id',
        'actor_name',
        'note',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(Referrer::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
