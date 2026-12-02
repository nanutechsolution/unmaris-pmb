<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FamilyInfo extends Model
{
    use HasFactory;

    protected $table = 'family_infos';

    protected $fillable = [
        'personal_info_id',
        'nama_ayah',
        'nik_ayah',
        'status_ayah',
        'pendidikan_ayah',
        'pekerjaan_ayah',
        'nama_ibu',
        'nik_ibu',
        'status_ibu',
        'pendidikan_ibu',
        'pekerjaan_ibu',
    ];

    protected $casts = [
        'status_ayah' => 'string',
        'status_ibu' => 'string',
    ];

    /**
     * Get the personal info that owns the family info.
     */
    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'personal_info_id');
    }
}