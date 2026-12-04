<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationEducation extends Model
{
    protected $table = 'application_educations';

    protected $fillable = [
        'application_id',
        'school_name',
        'school_type',
        'graduation_year',
        'school_address',
    ];

    protected $casts = [
        'graduation_year' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function isComplete(): bool
    {
        return filled($this->school_name) && filled($this->graduation_year);
    }
}
