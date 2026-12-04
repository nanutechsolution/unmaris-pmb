<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantFamily extends Model
{
    protected $table = 'applicant_families';

    protected $fillable = [
        'user_id',
        'father_name',
        'father_nik',
        'father_status',
        'father_education',
        'father_occupation',
        'mother_name',
        'mother_nik',
        'mother_status',
        'mother_education',
        'mother_occupation',
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
        'guardian_occupation',
    ];

    protected $casts = [
        'father_status' => 'string',
        'mother_status' => 'string',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return filled($this->father_name) && filled($this->mother_name);
    }
}
