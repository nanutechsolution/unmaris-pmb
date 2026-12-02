<?php

namespace App\Services;

use App\Models\Pendaftar;
use App\Models\PersonalInfo;
use App\Models\AcademicHistory;
use App\Models\FamilyInfo;
use App\Models\Document;
use App\Models\SelectionResult;
use App\Models\StatusTracking;
use App\Models\Payment;
use App\Rules\NikRule;
use App\Rules\NisnRule;
use App\Rules\TahunLulusRule;
use App\Rules\KeluargaRule;
use App\Rules\PaymentRule;
use App\Rules\SelectionRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

/**
 * Service layer for Pendaftar aggregate root business logic.
 * 
 * Provides centralized business rules for all pendaftar operations,
 * maintaining backward compatibility while enforcing single write path.
 * 
 * @see \App\Policies\PendaftarPolicy Authorization boundary
 */
class PendaftarService
{
    /**
     * Create a new pendaftar with all associated data.
     * 
     * All data is written through aggregate root tables with pendaftars
     * bridge columns retained for backward compatibility.
     * 
     * @param array $data Validated input data from controller/Livewire
     * @return Pendaftar The created pendaftar instance
     * @throws \Exception Jika validasi gagal
     */
    public function createPendaftar(array $data): Pendaftar
    {
        // Validasi lengkap sebelum transaksi
        $this->validasiNikNisn($data);
        $this->validasiTahunLulus($data);
        $this->validasiKeluarga($data);
        $this->validasiPembayaran($data);
        $this->validasiSeleksi($data);
        
        return DB::transaction(function () use ($data) {
            // 1. Create PersonalInfo (personal identity)
            $personalInfo = PersonalInfo::create([
                'user_id' => $data['user_id'],
                'nisn' => $data['nisn'] ?? null,
                'nik' => $data['nik'] ?? null,
                'tempat_lahir' => $data['tempat_lahir'],
                'tgl_lahir' => $data['tgl_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'alamat' => $data['alamat'],
                'agama' => $data['agama'] ?? 'islam',
                'nomor_hp' => $data['nomor_hp'] ?? null,
            ]);

            // 2. Create AcademicHistory
            $academicHistory = AcademicHistory::create([
                'user_id' => $data['user_id'],
                'personal_info_id' => $personalInfo->id,
                'asal_sekolah' => $data['asal_sekolah'] ?? null,
                'tahun_lulus' => $data['tahun_lulus'] ?? null,
                'pilihan_prodi_1' => $data['pilihan_prodi_1'] ?? null,
                'pilihan_prodi_2' => $data['pilihan_prodi_2'] ?? null,
                'status_pilihan_1' => $data['status_pilihan_1'] ?? null,
                'status_pilihan_2' => $data['status_pilihan_2'] ?? null,
                'prodi_diterima' => $data['prodi_diterima'] ?? null,
                'rekomendasi_prodi' => $data['rekomendasi_prodi'] ?? null,
            ]);

            // 3. Create FamilyInfo
            $familyInfo = FamilyInfo::create([
                'personal_info_id' => $personalInfo->id,
                'nama_ayah' => $data['nama_ayah'] ?? null,
                'nik_ayah' => $data['nik_ayah'] ?? null,
                'status_ayah' => $data['status_ayah'] ?? 'Hidup',
                'pendidikan_ayah' => $data['pendidikan_ayah'] ?? null,
                'pekerjaan_ayah' => $data['pekerjaan_ayah'] ?? null,
                'nama_ibu' => $data['nama_ibu'] ?? null,
                'nik_ibu' => $data['nik_ibu'] ?? null,
                'status_ibu' => $data['status_ibu'] ?? 'Hidup',
                'pendidikan_ibu' => $data['pendidikan_ibu'] ?? null,
                'pekerjaan_ibu' => $data['pekerjaan_ibu'] ?? null,
            ]);

            // 4. Create Document
            $document = Document::create([
                'personal_info_id' => $personalInfo->id,
                'foto_path' => $data['foto_path'] ?? null,
                'ktp_path' => $data['ktp_path'] ?? null,
                'akta_path' => $data['akta_path'] ?? null,
                'ijazah_path' => $data['ijazah_path'] ?? null,
                'transkrip_path' => $data['transkrip_path'] ?? null,
                'file_beasiswa' => $data['file_beasiswa'] ?? null,
                'jenis_dokumen' => $data['jenis_dokumen'] ?? 'ijazah',
                'doc_status' => $data['doc_status'] ?? 'pending',
            ]);

            // 5. Create SelectionResult
            $selectionResult = SelectionResult::create([
                'personal_info_id' => $personalInfo->id,
                'jadwal_ujian' => $data['jadwal_ujian'] ?? null,
                'lokasi_ujian' => $data['lokasi_ujian'] ?? null,
                'nilai_ujian' => $data['nilai_ujian'] ?? null,
                'catatan_penguji' => $data['catatan_penguji'] ?? null,
                'jadwal_wawancara' => $data['jadwal_wawancara'] ?? null,
                'pewawancara' => $data['pewawancara'] ?? null,
                'nilai_wawancara' => $data['nilai_wawancara'] ?? null,
                'catatan_wawancara' => $data['catatan_wawancara'] ?? null,
            ]);

            // 6. Create StatusTracking
            $statusTracking = StatusTracking::create([
                'user_id' => $data['user_id'],
                'status_pendaftaran' => $data['status_pendaftaran'] ?? 'draft',
                'status_pembayaran' => $data['status_pembayaran'] ?? 'belum_bayar',
                'is_locked' => $data['is_locked'] ?? false,
                'is_synced' => $data['is_synced'] ?? false,
            ]);

            // 7. Create Payment (with default nominal 200000.00)
            $payment = Payment::create([
                'personal_info_id' => $personalInfo->id,
                'nominal' => $data['nominal'] ?? 200000.00,
                'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
                'reference' => $data['reference'] ?? null,
                'status_pembayaran' => $data['status_pembayaran'] ?? 'belum_bayar',
            ]);

            // 8. Create Pendaftar bridge record (retained for backward compatibility)
            $pendaftar = Pendaftar::updateOrCreate(
                ['user_id' => $data['user_id']],
                [
                    'status_pendaftaran' => $data['status_pendaftaran'] ?? 'draft',
                    'status_pembayaran' => $data['status_pembayaran'] ?? 'belum_bayar',
                    'is_locked' => $data['is_locked'] ?? false,
                    'is_synced' => $data['is_synced'] ?? false,
                    // Note: nilai_ujian, nilai_wawancara, doc_status stored on aggregate roots
                ]
            );

            // Associate all aggregate roots back to pendaftar for convenience
            $pendaftar->load(['personalInfo', 'academicHistory', 'familyInfo', 'documents', 'selectionResult', 'statusTracking', 'payment']);

            return $pendaftar;
        });
    }

    /**
     * Update pendaftar status with business rule validation.
     * 
     * Validates that status transitions are allowed based on current state.
    * 
     * @param int $id Pendaftar ID
     * @param string $newStatus New status value
     * @param string $changedBy Role/user performing the change
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateStatus(int $id, string $newStatus, string $changedBy = 'admin'): array
    {
        return DB::transaction(function () use ($id, $newStatus, $changedBy) {
            $pendaftar = Pendaftar::with(['statusTracking', 'payment'])->findOrFail($id);
            $statusTracking = $pendaftar->statusTracking;

            // Validate status transition rules
            $allowedTransitions = $this->getAllowedStatusTransitions(
                $statusTracking->status_pendaftaran,
                $newStatus
            );

            if (!in_array($newStatus, $allowedTransitions)) {
                throw new \Exception(
                    "Transisi status dari {$statusTracking->status_pendaftaran} ke {$newStatus} tidak diizinkan"
                );
            }

            // Business rule: Cannot set lulus if payment not lunas
            if ($newStatus === 'lulus' && $pendaftar->payment->status_pembayaran !== 'lunas') {
                throw new \Exception('Gagal: Mahasiswa belum lunas pembayaran!');
            }

            // Business rule: Cannot set lulus if no nilai ujian/wawancara (if required)
            // Commented: optional requirement, can be enabled later
            // if ($newStatus === 'lulus' && $pendaftar->academicHistory->nilai_ujian <= 0) {
            //     throw new \Exception('Gagal: Nilai ujian wajib diinput untuk lulus!');
            // }

            // Update pendaftar bridge columns
            $pendaftar->status_pendaftaran = $newStatus;
            $pendaftar->save();

            // Update status_trackings (single source of truth)
            $statusTracking->status_pendaftaran = $newStatus;
            $statusTracking->save();

            // Update payment status if needed (consistency)
            // Payment status should mirror status_trackings status_pembayaran
            // But we keep payment status independent for transaction history

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => "Status pendaftaran BERHASIL diperbarui menjadi {$newStatus}"
            ];
        });
    }

    /**
     * Get allowed status transitions based on current state.
     *
     * @param string $currentCurrent Current status
     * @param string $target Target status
     * @return array List of allowed target statuses
     */
    private function getAllowedStatusTransitions(string $current, string $target): array
    {
        $transitions = [
            'draft' => ['submit', 'perbaikan'],
            'submit' => ['verifikasi', 'perbaikan'],
            'verifikasi' => ['lulus', 'gagal', 'perbaikan'],
            'lulus' => [], // Final status, no transitions
            'gagal' => ['submit', 'perbaikan'],
            'perbaikan' => ['submit', 'verifikasi'],
        ];

        // If target is in current's allowed list, allow it
        // Otherwise, only allow transitions that make business sense
        $allowed = $transitions[$current] ?? [];

        // Special: always allow perbaikan from any state
        if ($target === 'perbaikan') {
            return ['submit', 'verifikasi', 'gagal', 'perbaikan'];
        }

        return $allowed;
    }

    /**
     * Update payment status with validation.
     *
     * @param int $id Pendaftar ID
     * @param string $newStatus New payment status
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updatePaymentStatus(int $id, string $newStatus): array
    {
        return DB::transaction(function () use ($id, $newStatus) {
            $pendaftar = Pendaftar::with(['payment', 'statusTracking'])->findOrFail($id);
            $payment = $pendaftar->payment;
            $statusTracking = $pendaftar->statusTracking;

            // Validate status enum
            $validStatuses = [
                'belum_bayar',
                'menunggu_verifikasi',
                'lunas',
                'ditolak',
                'perlu_perbaikan',
                'reject',
            ];

            if (!in_array($newStatus, $validStatuses)) {
                throw new \Exception("Status pembayaran '{$newStatus}' tidak valid");
            }

            // Update payment
            $payment->status_pembayaran = $newStatus;
            $payment->save();

            // Update status_trackings to mirror
            $statusTracking->status_pembayaran = $newStatus;
            $statusTracking->save();

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => "Status pembayaran BERHASIL diperbarui menjadi {$newStatus}"
            ];
        });
    }

    /**
     * Submit pendaftaran (step 4 finalization).
     * 
     * Validates completeness before submission.
     * 
     * @param int $id Pendaftar ID
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function submitPendaftar(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $pendaftar = Pendaftar::with(['personalInfo', 'academicHistory', 'familyInfo', 'documents', 'selectionResult', 'statusTracking', 'payment'])->findOrFail($id);

            // Validate completeness: all required data must be present
            $errors = [];

            // Personal info must have nisn or nik
            if (is_null($pendaftar->personalInfo->nisn) && is_null($pendaftar->personalInfo->nik)) {
                $errors[] = 'NISN atau NIK wajib diisi';
            }

            // Academic history must have asal_sekolah and tahun_lulus
            if (is_null($pendaftar->academicHistory->asal_sekolah)) {
                $errors[] = 'Asal sekolah wajib diisi';
            }
            if (is_null($pendaftar->academicHistory->tahun_lulus)) {
                $errors[] = 'Tahun lulus wajib diisi';
            }

            // Family info must have nama_ayah and nama_ibu
            if (is_null($pendaftar->familyInfo->nama_ayah)) {
                $errors[] = 'Nama ayah wajib diisi';
            }
            if (is_null($pendaftar->familyInfo->nama_ibu)) {
                $errors[] = 'Nama ibu wajib diisi';
            }

            // Documents must have required paths based on jenis_dokumen
            if (is_null($pendaftar->documents->foto_path)) {
                $errors[] = 'Foto wajib diunggah';
            }
            if ($pendaftar->documents->jenis_dokumen === 'ijazah' && is_null($pendaftar->documents->ijazah_path)) {
                $errors[] = 'Ijazah wajib diunggah';
            }
            if ($pendaftar->documents->jenis_dokumen === 'ijazah' && is_null($pendaftar->documents->transkrip_path)) {
                $errors[] = 'Transkrip wajib diunggah';
            }

            if (!empty($errors)) {
                throw new \Exception(implode(', ', $errors));
            }

            // Update status to submit
            $pendaftar->status_pendaftaran = 'submit';
            $pendaftar->save();

            // Update status_trackings
            $statusTracking = $pendaftar->statusTracking;
            $statusTracking->status_pendaftaran = 'submit';
            $statusTracking->save();

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Pendaftaran berhasil disubmit untuk verifikasi'
            ];
        });
    }

    /**
     * Update personal info data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Personal info data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updatePersonalInfo(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('personalInfo')->findOrFail($pendaftarId);
            $personalInfo = $pendaftar->personalInfo;

            $personalInfo->update([
                'nisn' => $data['nisn'] ?? $personalInfo->nisn,
                'nik' => $data['nik'] ?? $personalInfo->nik,
                'tempat_lahir' => $data['tempat_lahir'] ?? $personalInfo->tempat_lahir,
                'tgl_lahir' => $data['tgl_lahir'] ?? $personalInfo->tgl_lahir,
                'jenis_kelamin' => $data['jenis_kelamin'] ?? $personalInfo->jenis_kelamin,
                'alamat' => $data['alamat'] ?? $personalInfo->alamat,
                'agama' => $data['agama'] ?? $personalInfo->agama,
                'nomor_hp' => $data['nomor_hp'] ?? $personalInfo->nomor_hp,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Data pribadi berhasil diperbarui'
            ];
        });
    }

    /**
     * Update academic history data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Academic history data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateAcademicHistory(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('academicHistory')->findOrFail($pendaftarId);
            $academicHistory = $pendaftar->academicHistory;

            $academicHistory->update([
                'asal_sekolah' => $data['asal_sekolah'] ?? $academicHistory->asal_sekolah,
                'tahun_lulus' => $data['tahun_lulus'] ?? $academicHistory->tahun_lulus,
                'pilihan_prodi_1' => $data['pilihan_prodi_1'] ?? $academicHistory->pilihan_prodi_1,
                'pilihan_prodi_2' => $data['pilihan_prodi_2'] ?? $academicHistory->pilihan_prodi_2,
                'status_pilihan_1' => $data['status_pilihan_1'] ?? $academicHistory->status_pilihan_1,
                'status_pilihan_2' => $data['status_pilihan_2'] ?? $academicHistory->status_pilihan_2,
                'prodi_diterima' => $data['prodi_diterima'] ?? $academicHistory->prodi_diterima,
                'rekomendasi_prodi' => $data['rekomendasi_prodi'] ?? $academicHistory->rekomendasi_prodi,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Riwayat akademik berhasil diperbarui'
            ];
        });
    }

    /**
     * Update family info data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Family info data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateFamilyInfo(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('familyInfo')->findOrFail($pendaftarId);
            $familyInfo = $pendaftar->familyInfo;

            $familyInfo->update([
                'nama_ayah' => $data['nama_ayah'] ?? $familyInfo->nama_ayah,
                'nik_ayah' => $data['nik_ayah'] ?? $familyInfo->nik_ayah,
                'status_ayah' => $data['status_ayah'] ?? $familyInfo->status_ayah,
                'pendidikan_ayah' => $data['pendidikan_ayah'] ?? $familyInfo->pendidikan_ayah,
                'pekerjaan_ayah' => $data['pekerjaan_ayah'] ?? $familyInfo->pekerjaan_ayah,
                'nama_ibu' => $data['nama_ibu'] ?? $familyInfo->nama_ibu,
                'nik_ibu' => $data['nik_ibu'] ?? $familyInfo->nik_ibu,
                'status_ibu' => $data['status_ibu'] ?? $familyInfo->status_ibu,
                'pendidikan_ibu' => $data['pendidikan_ibu'] ?? $familyInfo->pendidikan_ibu,
                'pekerjaan_ibu' => $data['pekerjaan_ibu'] ?? $familyInfo->pekerjaan_ibu,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Data keluarga berhasil diperbarui'
            ];
        });
    }

    /**
     * Update document data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Document data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateDocument(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('documents')->findOrFail($pendaftarId);
            $document = $pendaftar->documents;

            $document->update([
                'foto_path' => $data['foto_path'] ?? $document->foto_path,
                'ktp_path' => $data['ktp_path'] ?? $document->ktp_path,
                'akta_path' => $data['akta_path'] ?? $document->akta_path,
                'ijazah_path' => $data['ijazah_path'] ?? $document->ijazah_path,
                'transkrip_path' => $data['transkrip_path'] ?? $document->transkrip_path,
                'file_beasiswa' => $data['file_beasiswa'] ?? $document->file_beasiswa,
                'jenis_dokumen' => $data['jenis_dokumen'] ?? $document->jenis_dokumen,
                'doc_status' => $data['doc_status'] ?? $document->doc_status,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Data dokumen berhasil diperbarui'
            ];
        });
    }

    /**
     * Update selection result data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Selection result data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateSelectionResult(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('selectionResult')->findOrFail($pendaftarId);
            $selectionResult = $pendaftar->selectionResult;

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

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Hasil seleksi berhasil diperbarui'
            ];
        });
    }

    /**
     * Update status tracking data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Status tracking data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updateStatusTracking(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('statusTracking')->findOrFail($pendaftarId);
            $statusTracking = $pendaftar->statusTracking;

            $statusTracking->update([
                'status_pendaftaran' => $data['status_pendaftaran'] ?? $statusTracking->status_pendaftaran,
                'status_pembayaran' => $data['status_pembayaran'] ?? $statusTracking->status_pembayaran,
                'is_locked' => $data['is_locked'] ?? $statusTracking->is_locked,
                'is_synced' => $data['is_synced'] ?? $statusTracking->is_synced,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Status tracking berhasil diperbarui'
            ];
        });
    }

    /**
     * Update payment data.
     *
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Payment data
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function updatePayment(int $pendaftarId, array $data): array
    {
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with('payment')->findOrFail($pendaftarId);
            $payment = $pendaftar->payment;

            $payment->update([
                'nominal' => $data['nominal'] ?? $payment->nominal,
                'bukti_pembayaran' => $data['bukti_pembayaran'] ?? $payment->bukti_pembayaran,
                'reference' => $data['reference'] ?? $payment->reference,
                'status_pembayaran' => $data['status_pembayaran'] ?? $payment->status_pembayaran,
            ]);

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Data pembayaran berhasil diperbarui'
            ];
        });
    }

    /**
     * Lock pendaftar data (finalization).
     * 
     * Markas data sudah final dan tidak dapat diubah.
     * 
     * @param int $id Pendaftar ID
     * @return array ['success' => bool, 'pendaftar' => Pendaftar, 'message' => string]
     */
    public function lockPendaftar(int $id): array
    {
        return DB::transaction(function () use ($id) {
            $pendaftar = Pendaftar::with('statusTracking')->findOrFail($id);

            $pendaftar->is_locked = true;
            $pendaftar->save();

            // Also update status_trackings
            $statusTracking = $pendaftar->statusTracking;
            $statusTracking->is_locked = true;
            $statusTracking->save();

            return [
                'success' => true,
                'pendaftar' => $pendaftar,
                'message' => 'Data pendaftar berhasil dikunci (finalisasi)'
            ];
        });
    }

    /**
     * Check if pendaftar can be modified (not locked).
     *
     * @param int $id Pendaftar ID
     * @return bool True if can be modified
     */
    public function canModify(int $id): bool
    {
        $pendaftar = Pendaftar::find($id);
        return $pendaftar && !$pendaftar->is_locked;
    }

    /**
     * Get pendaftar summary data for display.
     *
     * @param int $id Pendaftar ID
     * @return array Summary data
     */
    public function getSummary(int $id): array
    {
        $pendaftar = Pendaftar::with(['personalInfo', 'academicHistory', 'familyInfo', 'documents', 'selectionResult', 'statusTracking', 'payment'])->findOrFail($id);

        return [
            'id' => $pendaftar->id,
            'nisn' => $pendaftar->personalInfo->nisn,
            'nik' => $pendaftar->personalInfo->nik,
            'nama_lengkap' => $pendaftar->user->name,
            'status_pendaftaran' => $pendaftar->status_pendaftaran,
            'status_pembayaran' => $pendaftar->status_pembayaran,
            'is_locked' => $pendaftar->is_locked,
            'is_synced' => $pendaftar->is_synced,
            'nilai_ujian' => $pendaftar->academicHistory->nilai_ujian,
            'nilai_wawancara' => $pendaftar->academicHistory->nilai_wawancara,
            'prodi_diterima' => $pendaftar->academicHistory->prodi_diterima,
            'nominal_pembayaran' => $pendaftar->payment->nominal,
            'status_ayah' => $pendaftar->familyInfo->status_ayah,
            'status_ibu' => $pendaftar->familyInfo->status_ibu,
            'jenis_dokumen' => $pendaftar->documents->jenis_dokumen,
            'doc_status' => $pendaftar->documents->doc_status,
        ];
    }

    /**
     * Validasi NIK dan NISN.
     *
     * @param array $data Data pendaftar
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiNikNisn(array $data): void
    {
        // Validasi NIK
        if (isset($data['nik'])) {
            $nikRule = new NikRule();
            $nikRule->validate('nik', $data['nik'], function ($message) {
                throw new \Exception('Validasi NIK gagal: ' . $message);
            });
        }
        
        // Validasi NISN
        if (isset($data['nisn'])) {
            $nisnRule = new NisnRule();
            $nisnRule->validate('nisn', $data['nisn'], function ($message) {
                throw new \Exception('Validasi NISN gagal: ' . $message);
            });
        }
    }

    /**
     * Validasi tahun lulus.
     *
     * @param array $data Data pendaftar
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiTahunLulus(array $data): void
    {
        if (isset($data['tahun_lulus'])) {
            $tahunLulusRule = new TahunLulusRule();
            $tahunLulusRule->validate('tahun_lulus', $data['tahun_lulus'], function ($message) {
                throw new \Exception('Validasi tahun lulus gagal: ' . $message);
            });
        }
    }

    /**
     * Validasi data keluarga.
     *
     * @param array $data Data pendaftar
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiKeluarga(array $data): void
    {
        if (isset($data['status_ayah'])) {
            KeluargaRule::validateStatusOrtu($data['status_ayah'], function ($message) {
                throw new \Exception('Validasi status ayah gagal: ' . $message);
            });
            KeluargaRule::validateNikOrtu($data['nik_ayah'] ?? null, function ($message) {
                throw new \Exception('Validasi NIK ayah gagal: ' . $message);
            }, $data['status_ayah'] ?? '');
        }
        
        if (isset($data['status_ibu'])) {
            KeluargaRule::validateStatusOrtu($data['status_ibu'], function ($message) {
                throw new \Exception('Validasi status ibu gagal: ' . $message);
            });
            KeluargaRule::validateNikOrtu($data['nik_ibu'] ?? null, function ($message) {
                throw new \Exception('Validasi NIK ibu gagal: ' . $message);
            }, $data['status_ibu'] ?? '');
        }
        
        if (isset($data['pekerjaan_ayah'])) {
            KeluargaRule::validatePekerjaan($data['pekerjaan_ayah'], function ($message) {
                throw new \Exception('Validasi pekerjaan ayah gagal: ' . $message);
            });
        }
        
        if (isset($data['pekerjaan_ibu'])) {
            KeluargaRule::validatePekerjaan($data['pekerjaan_ibu'], function ($message) {
                throw new \Exception('Validasi pekerjaan ibu gagal: ' . $message);
            });
        }
    }

    /**
     * Validasi data pembayaran.
     *
     * @param array $data Data pendaftar
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiPembayaran(array $data): void
    {
        if (isset($data['nominal'])) {
            $paymentRule = new PaymentRule();
            $paymentRule::validateNominal($data['nominal'], function ($message) {
                throw new \Exception('Validasi nominal pembayaran gagal: ' . $message);
            });
        }
        
        if (isset($data['reference'])) {
            $paymentRule::validateReference($data['reference'], function ($message) {
                throw new \Exception('Validasi reference pembayaran gagal: ' . $message);
            }, $data['user_id'] ?? null);
        }
        
        if (isset($data['status_pembayaran'])) {
            $paymentRule::validateStatusPembayaran($data['status_pembayaran'], function ($message) {
                throw new \Exception('Validasi status pembayaran gagal: ' . $message);
            });
        }
    }

    /**
     * Validasi data seleksi.
     *
     * @param array $data Data pendaftar
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiSeleksi(array $data): void
    {
        // Validasi nilai ujian dan wawancara
        $nilaiUjian = $data['nilai_ujian'] ?? null;
        $nilaiWawancara = $data['nilai_wawancara'] ?? null;
        
        SelectionRule::validateNilaiUjian($nilaiUjian, function ($message) {
            throw new \Exception('Validasi nilai ujian gagal: ' . $message);
        });
        SelectionRule::validateNilaiWawancara($nilaiWawancara, function ($message) {
            throw new \Exception('Validasi nilai wawancara gagal: ' . $message);
        });
        
        // Validasi bahwa setidaknya ada satu nilai
        SelectionRule::validateAtLeastOneScore($nilaiUjian, $nilaiWawancara, function ($message) {
            throw new \Exception('Validasi skor seleksi gagal: ' . $message);
        });
    }
}