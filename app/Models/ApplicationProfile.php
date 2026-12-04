<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationProfile extends Model
{
    protected $fillable = [
        'application_id',
        'full_name',
        'email',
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

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function isComplete(): bool
    {
        return filled($this->nik)
            && filled($this->birth_place)
            && filled($this->birth_date)
            && filled($this->gender)
            && filled($this->religion)
            && filled($this->phone)
            && filled($this->address)
            && filled($this->village)
            && filled($this->district)
            && filled($this->regency)
            && filled($this->province);
    }
}
