<?php

namespace App\Models;

use App\Enums\CommitteeDecreeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommitteeDecree extends Model
{
    protected $fillable = [
        'committee_id',
        'type',
        'number',
        'decree_date',
        'snapshot',
        'issued_by',
        'issued_at',
        'notes',
    ];

    protected $casts = [
        'type' => CommitteeDecreeType::class,
        'decree_date' => 'date',
        'snapshot' => 'array',
        'issued_at' => 'datetime',
    ];

    public function committee(): BelongsTo
    {
        return $this->belongsTo(Committee::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
