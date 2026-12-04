<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantEducation extends Model
{
    protected $table = 'applicant_educations';

    protected $fillable = [
        'user_id',
        'school_name',
        'school_type',
        'graduation_year',
        'school_address',
    ];

    protected $casts = [
        'graduation_year' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return filled($this->school_name) && filled($this->graduation_year);
    }
}
