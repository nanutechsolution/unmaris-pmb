<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDataScope extends Model
{
    public const TYPE_ALL = 'all';
    public const TYPE_PERIOD = 'period';
    public const TYPE_WAVE = 'wave';
    public const TYPE_STUDY_PROGRAM = 'study_program';

    protected $fillable = [
        'user_id',
        'scope_type',
        'scope_id',
        'granted_by',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
