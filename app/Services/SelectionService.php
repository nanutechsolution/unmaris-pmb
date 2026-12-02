<?php

namespace App\Services;

use App\Models\Pendaftar;
use App\Models\SelectionResult;
use App\Models\AcademicHistory;
use Illuminate\Support\Facades\DB;
use Exception;

/**
 * Service layer for Selection/Selection Result business logic.
 * 
 * Handles saving selection results, validating requirements,
 * and managing selection decisions. Does NOT create new scoring
 * formulas or passing grades - maintains actual rules.
 * 
 * @see \App\Policies\PendaftarPolicy Authorization boundary
 */
class SelectionService
{
    /**
     * Save selection result for a pendaftar.
     * 
     * Centralizes the write path for selection data, ensuring
     * consistency between selection_results table and related models.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Selection data (nilai_ujian, nilai_wawancara, etc.)
     * @return array ['success' => bool, 'selectionResult' => SelectionResult, 'message' => string]
     */
    public function saveSelectionResult(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with(['selectionResult', 'personalInfo'])->findOrFail($pendaftarId);

            // Idempotent: if selection result already exists, update it
            if ($pendaftar->selectionResult) {
                $selectionResult = $pendaftar->selectionResult;
            } else {
                $selectionResult = SelectionResult::create([
                    'personal_info_id' => $pendaftar->personalInfo->id,
                ]);
            }

            // Update selection result fields
            $selectionResult->update([
                'jadwal_ujian' => $data['jadwal_ujian'] ?? $selectionResult->jadwal_ujian,
                'lokasi_ujian' => $data['lokasi_ujian'] ?? $selectionResult->lokasi_ujian,
                'nilai_ujian' => $data['nilai_ujian'] ?? $selectionResult->nilai_ujian,
                'catatan_penguji' => $data['catatan_penguji'] ?? $selectionResult->catatan_penguji,
                'jadwal_wawancara' => $data['jadwal_wawancara'] ?? $selectionResult->jadwal_wawancara,
                'pewawancara' => $data['pewawancara'] ?? $selectionResult->pewawancara,
                'nilai_wawancara' => $data['nilai_wawancara'] ?? $selectionResult->nilai_wawancara,
                'catatan_wawancara' => $data['catatan_wawancara'] ?? $selectionResult->catatan_wawancara,
            ]);

            // Also update pendaftar bridge columns if present
            $pendaftar->jadwal_ujian = $selectionResult->jadwal_ujian;
            $pendaftar->nilai_ujian = $selectionResult->nilai_ujian;
            $pendaftar->jadwal_wawancara = $selectionResult->jadwal_wawancara;
            $pendaftar->nilai_wawancara = $selectionResult->nilai_wawancara;
            $pendaftar->save();

            return [
                'success' => true,
                'selectionResult' => $selectionResult,
                'message' => 'Hasil seleksi berhasil disimpan'
            ];
        });
    }

    /**
     * Validate selection requirements for a pendaftar.
     * 
     * Checks that minimum data is present for selection to be valid.
     * Does NOT determine passing/failing - maintains actual rules.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @return array ['valid' => bool, 'errors' => array, 'message' => string]
     */
    public function validateSelectionRequirements(int $pendaftarId): array
    {
        return DB::transaction(function () use ($pendaftarId) {
            $pendaftar = Pendaftar::with([
                'personalInfo',
                'academicHistory',
                'selectionResult',
            ])->findOrFail($pendaftarId);

            $errors = [];
            $warnings = [];

            // Check academic history has basic data
            $ah = $pendaftar->academicHistory;
            if (is_null($ah->asal_sekolah)) {
                $errors[] = 'Asal sekolah belum diinput';
            }
            if (is_null($ah->tahun_lulus)) {
                $errors[] = 'Tahun lulus belum diinput';
            }

            // Check selection result has data
            $sr = $pendaftar->selectionResult;
            if (is_null($sr->nilai_ujian) && is_null($sr->nilai_wawancara)) {
                $errors[] = 'Nilai ujian atau wawancara belum diinput';
            }

            // Check NIK/NISN presence
            if (is_null($pendaftar->personalInfo->nisn) && is_null($pendaftar->personalInfo->nik)) {
                $errors[] = 'NISN atau NIK belum terisi';
            }

            $valid = empty($errors);

            return [
                'valid' => $valid,
                'errors' => $errors,
                'warnings' => $warnings,
                'message' => $valid ? 'Persyaratan seleksi terpenuhi' : 'Persyaratan seleksi tidak lengkap: ' . implode(', ', $errors)
            ];
        });
    }

    /**
     * Get selection summary for a pendaftar.
     *
     * @param int $pendaftarId Pendaftar ID
     * @return array Selection summary
     */
    public function getSummary(int $pendaftarId): array
    {
        $pendaftar = Pendaftar::with(['selectionResult', 'academicHistory', 'personalInfo'])->findOrFail($pendaftarId);
        $sr = $pendaftar->selectionResult;

        return [
            'id' => $sr->id,
            'jadwal_ujian' => $sr->jadwal_ujian,
            'lokasi_ujian' => $sr->lokasi_ujian,
            'nilai_ujian' => $sr->nilai_ujian,
            'nilai_wawancara' => $sr->nilai_wawancara,
            'catatan_penguji' => $sr->catatan_penguji,
            'jadwal_wawancara' => $sr->jadwal_wawancara,
            'pewawancara' => $sr->pewawancara,
            'catatan_wawancara' => $sr->catatan_wawancara,
            'tahun_lulus' => $pendaftar->academicHistory->tahun_lulus,
            'prodi_diterima' => $pendaftar->academicHistory->prodi_diterima,
            'asal_sekolah' => $pendaftar->academicHistory->asal_sekolah,
        ];
    }

    /**
     * Get selection data for a pendaftar (alias for getSummary).
     *
     * @param int $pendaftarId Pendaftar ID
     * @return array Selection data
     */
    public function getSelectionData(int $pendaftarId): array
    {
        return $this->getSummary($pendaftarId);
    }

    /**
     * Check if selection result exists and has data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @return bool True if selection result exists with data
     */
    public function hasSelectionData(int $pendaftarId): bool
    {
        $pendaftar = Pendaftar::with('selectionResult')->find($pendaftarId);
        if (! $pendaftar || ! $pendaftar->selectionResult) {
            return false;
        }

        $sr = $pendaftar->selectionResult;
        return !is_null($sr->nilai_ujian) || !is_null($sr->nilai_wawancara) || !is_null($sr->jadwal_ujian);
    }

    /**
     * Get allowed fields for selection result update based on current state.
     *
     * @param int $pendaftarId Pendaftar ID
     * @return array Allowed fields
     */
    public function getUpdatableFields(int $pendaftarId): array
    {
        $pendaftar = Pendaftar::with('selectionResult')->findOrFail($pendaftarId);
        $sr = $pendaftar->selectionResult;

        // If already locked (final decision), only limited fields can be updated
        $isLocked = $pendaftar->is_locked;

        return [
            'can_update_nilai' => ! $isLocked,
            'can_update_jadwal' => ! $isLocked,
            'can_update_catatan' => ! $isLocked,
            'fields' => [
                'nilai_ujian' => ! $isLocked,
                'nilai_wawancara' => ! $isLocked,
                'jadwal_ujian' => ! $isLocked,
                'jadwal_wawancara' => ! $isLocked,
                'catatan_penguji' => ! $isLocked,
                'catatan_wawancara' => ! $isLocked,
                'pewawancara' => ! $isLocked,
            ],
        ];
    }
}