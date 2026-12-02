<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicHistory extends Model
{
    use HasFactory;

    protected $table = 'academic_histories';

    protected $fillable = [
        'personal_info_id',
        'asal_sekolah',
        'tahun_lulus',
        'pilihan_prodi_1',
        'pilihan_prodi_2',
        'status_pilihan_1',
        'status_pilihan_2',
        'prodi_diterima',
        'rekomendasi_prodi',
    ];

    protected $casts = [
        'tahun_lulus' => 'integer',
    ];

    /**
     * Get the personal info that owns the academic history.
     */
    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'personal_info_id');
    }

    /**
     * Get the user that owns the academic history.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}