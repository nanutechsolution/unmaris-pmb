<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nik',
        'nisn',
        'birth_place',
        'birth_date',
        'gender',
        'religion',
        'phone',
        'address',
        'village',
        'district',
        'regency',
        'province',
        'postal_code',
        'photo_path',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isComplete(): bool
    {
        return filled($this->nik)
            && filled($this->birth_place)
            && $this->birth_date !== null
            && filled($this->gender)
            && filled($this->religion)
            && filled($this->phone)
            && filled($this->address);
    }
}
