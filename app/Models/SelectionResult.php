<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SelectionResult extends Model
{
    use HasFactory;

    protected $table = 'selection_results';

    protected $fillable = [
        'personal_info_id',
        'jadwal_ujian',
        'lokasi_ujian',
        'nilai_ujian',
        'catatan_penguji',
        'jadwal_wawancara',
        'pewawancara',
        'nilai_wawancara',
        'catatan_wawancara',
    ];

    protected $casts = [
        'nilai_ujian' => 'integer',
        'nilai_wawancara' => 'integer',
    ];

    /**
     * Get the personal info that owns the selection result.
     */
    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'personal_info_id');
    }
}