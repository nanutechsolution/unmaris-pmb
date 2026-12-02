<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $table = 'documents';

    protected $fillable = [
        'personal_info_id',
        'foto_path',
        'ktp_path',
        'akta_path',
        'ijazah_path',
        'transkrip_path',
        'file_beasiswa',
        'jenis_dokumen',
        'doc_status',
    ];

    protected $casts = [
        'doc_status' => 'string',
    ];

    /**
     * Get the personal info that owns the document.
     */
    public function personalInfo()
    {
        return $this->belongsTo(PersonalInfo::class, 'personal_info_id');
    }
}