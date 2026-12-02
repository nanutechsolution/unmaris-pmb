<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pendaftar extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
        'status_pendaftaran',
        'status_pembayaran',
        'is_synced',
        'nilai_ujian',
        'nilai_wawancara',
        'is_locked',
    ];

    // Casting tipe data otomatis
    protected $casts = [
        'jadwal_ujian' => 'datetime',
        'jadwal_wawancara' => 'datetime',
        'tgl_lahir' => 'date',
        'is_locked' => 'boolean',
        'is_synced' => 'boolean',
        'nilai_ujian' => 'integer',
        'nilai_wawancara' => 'integer',
        'doc_status' => 'array',
    ];

    /**
     * Relation to user.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation to personal info aggregate root.
     * Contains: nisn, nik, tempat_lahir, tgl_lahir, jenis_kelamin, agama, nomor_hp
     */
    public function personalInfo()
    {
        return $this->hasOne(PersonalInfo::class, 'user_id', 'user_id');
    }

    /**
     * Relation to academic history aggregate root.
     * Contains: asal_sekolah, tahun_lulus, pilihan_prodi_1/2, status_pilihan_1/2, prodi_diterima, rekomendasi_prodi
     * Delegates through user_id foreign key on academic_histories table.
     */
    public function academicHistory()
    {
        return $this->hasOne(AcademicHistory::class, 'user_id', 'user_id');
    }

    /**
     * Relation to family info aggregate root.
     * Contains: nama_ayah, nik_ayah, status_ayah, pendidikan_ayah, pekerjaan_ayah, nama_ibu, nik_ibu, status_ibu, pendidikan_ibu, pekerjaan_ibu
     */
    public function familyInfo()
    {
        // family_infos.personal_info_id -> personal_infos.id
        // personal_infos.user_id -> users.id (pendaftars.user_id -> users.id)
        // Two-hop: Pendaftar -> PersonalInfo -> FamilyInfo
        return $this->hasOneThrough(
            FamilyInfo::class,
            PersonalInfo::class,
            'user_id',
            'personal_info_id',
            'user_id',
            'id'
        );
    }

    /**
     * Relation to documents aggregate root.
     * Contains: foto_path, ktp_path, akta_path, ijazah_path, transkrip_path, file_beasiswa, doc_status
     */
    public function documents()
    {
        // documents.personal_info_id -> personal_infos.id
        // personal_infos.user_id -> users.id (pendaftars.user_id -> users.id)
        // Two-hop: Pendaftar -> PersonalInfo -> Document
        return $this->hasOneThrough(
            Document::class,
            PersonalInfo::class,
            'user_id',
            'personal_info_id',
            'user_id',
            'id'
        );
    }

    /**
     * Relation to selection results aggregate root.
     * Contains: jadwal_ujian, lokasi_ujian, nilai_ujian, catatan_penguji, jadwal_wawancara, pewawancara, nilai_wawancara, catatan_wawancara
     */
    public function selectionResult()
    {
        // selection_results.personal_info_id -> personal_infos.id
        // personal_infos.user_id -> users.id (pendaftars.user_id -> users.id)
        // Two-hop: Pendaftar -> PersonalInfo -> SelectionResult
        return $this->hasOneThrough(
            SelectionResult::class,
            PersonalInfo::class,
            'user_id',
            'personal_info_id',
            'user_id',
            'id'
        );
    }

    /**
     * Relation to status tracking aggregate root.
     * Contains: status_pendaftaran, status_pembayaran, is_locked, is_synced
     */
    public function statusTracking()
    {
        return $this->hasOne(StatusTracking::class, 'user_id', 'user_id');
    }

    /**
     * Relation to payment aggregate root.
     * Contains: nominal, bukti_pembayaran, status_pembayaran
     */
    public function payment()
    {
        // payments.personal_info_id -> personal_infos.id
        // personal_infos.user_id -> users.id (pendaftars.user_id -> users.id)
        // Two-hop: Pendaftar -> PersonalInfo -> Payment
        return $this->hasOneThrough(
            Payment::class,
            PersonalInfo::class,
            'user_id',
            'personal_info_id',
            'user_id',
            'id'
        );
    }

    /**
     * Relation to scholarship.
     */
    public function scholarship()
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Relation to gelombang.
     */
    public function gelombang()
    {
        return $this->belongsTo(Gelombang::class, 'gelombang_id');
    }

    /**
     * Scope: only registrations belonging to the given academic year label.
     */
    public function scopeForTahunAkademik(Builder $query, ?string $tahun): Builder
    {
        if ($tahun === null || $tahun === '') {
            return $query;
        }

        return $query->whereHas('gelombang', function ($q) use ($tahun) {
            $q->where('tahun_akademik', $tahun);
        });
    }

    /**
     * Scope: registrations without a (usable) academic year link.
     *
     * These are legacy records that require manual reconciliation and must
     * remain reachable from the admin UI.
     */
    public function scopeTanpaTahunAkademik(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('gelombang_id')
                ->orWhereHas('gelombang', function ($g) {
                    $g->whereNull('tahun_akademik')->orWhere('tahun_akademik', '');
                });
        });
    }

    /**
     * Academic year label of the registration (null when not mapped yet).
     */
    public function tahunAkademik(): ?string
    {
        return $this->gelombang?->tahun_akademik;
    }

    /**
     * Relation to ujian pesertas.
     */
    public function ujianPesertas()
    {
        return $this->hasMany(UjianPeserta::class, 'pendaftar_id');
    }

    /**
     * Helper: Cek apakah sudah lulus
     */
    public function isLulus()
    {
        return $this->status_pendaftaran === 'lulus';
    }

    /**
     * Helper: Cek apakah data sudah disinkronkan ke SIAKAD
     */
    public function isSynced()
    {
        return $this->is_synced;
    }

    /**
     * Helper: Cek apakah data terkunci (finalisasi)
     */
    public function isLocked()
    {
        return $this->is_locked;
    }

    /**
     * Helper: Cek apakah jadwal ujian sudah diset
     */
    public function hasSchedule()
    {
        return !is_null($this->jadwal_ujian);
    }
}