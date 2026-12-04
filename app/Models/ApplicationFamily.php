<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationFamily extends Model
{
    protected $fillable = [
        'application_id',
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

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function isComplete(): bool
    {
        return filled($this->father_name)
            && filled($this->father_status)
            && filled($this->mother_name)
            && filled($this->mother_status);
    }
}
