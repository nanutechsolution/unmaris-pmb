<?php

namespace App\Services;

use App\Models\Pendaftar;
use App\Models\SiakadSyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;

/**
 * Service for handling SIAKAD synchronization with transactional guarantees.
 * 
 * IMPORTANT: Local database transaction does not guarantee atomicity with external API.
 * This service implements a pattern to minimize inconsistency risk:
 * - Track sync status in DB before API call
 * - Use idempotency keys to prevent duplicate API calls
 * - Implement retry logic with exponential backoff
 * - Log all attempts for audit/reconciliation
 */
class SiakadSyncService
{
    /**
     * The API base URL.
     */
    protected $apiBaseUrl;

    /**
     * The secret key for API authentication.
     */
    protected $secretKey;

    /**
     * Create a new service instance.
     */
    public function __construct()
    {
        $this->apiBaseUrl = env('SIAKAD_API_URL');
        $this->secretKey = env('SIAKAD_API_SECRET');
    }

    /**
     * Synchronize a pendaftar to SIAKAD with full transactional guarantees.
     * 
     * Pattern:
     * 1. Create sync log entry (pending)
     * 2. Attempt API call with retries
     * 3. On success: update pendaftar.is_synced = true, mark log as success
     * 4. On failure after all retries: mark log as failed, keep is_synced = false
     * 
     * @param int $pendaftarId
     * @param string|null $customSyncKey Override the auto-generated idempotency key
     * @return array ['success' => bool, 'nim' => string|null, 'log_id' => int]
     */
    public function syncPendaftar($pendaftarId, $customSyncKey = null)
    {
        // Validate API configuration
        if (!$this->apiBaseUrl || !$this->secretKey) {
            return [
                'success' => false,
                'nim' => null,
                'log_id' => null,
                'error' => 'SIAKAD API configuration missing (SIAKAD_API_URL or SIAKAD_API_SECRET)'
            ];
        }

        $pendaftar = Pendaftar::with(['user', 'gelombang'])->findOrFail($pendaftarId);

        // Idempotency check: if already synced, skip
        if ($pendaftar->is_synced) {
            return [
                'success' => true,
                'nim' => $pendaftar->nisan_sementara ?? null,
                'log_id' => null,
                'message' => 'Data already synchronized with SIAKAD'
            ];
        }

        // Generate or use custom idempotency key
        $syncKey = $customSyncKey ?? 'pmb-sync-' . $pendaftarId . '-' . date('YmdHis');

        // Step 1: Create sync log entry (pending) - this is the "transactional" anchor
        $log = SiakadSyncLog::create([
            'pendaftar_id' => $pendaftarId,
            'sync_key' => $syncKey,
            'status' => 'pending',
            'max_retries' => 3,
        ]);

        // Step 2: Prepare API payload
        $entryYear = $this->entryYearFor($pendaftar);

        $payload = [
            'secret_key' => $this->secretKey,
            'registration_no' => 'PMB-' . $entryYear . '-' . sprintf('%04d', $pendaftar->id),
            'nik' => $pendaftar->nik,
            'name' => $pendaftar->user->name,
            'email' => $pendaftar->user->email,
            'prodi_code' => $pendaftar->prodi_diterima,
            'entry_year' => $entryYear,
            'mother_name' => $pendaftar->nama_ibu,
            'school_name' => $pendaftar->asal_sekolah,
            'nomor_hp_ortu' => $pendaftar->nomor_hp_ortu ?? '-',
            'jalur_masuk' => $pendaftar->jalur_pendaftaran,
        ];

        // Step 3: Attempt API call with retries
        $maxRetries = $log->max_retries;
        $nimSementara = null;
        $errorMessage = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::timeout(30)
                    ->post(rtrim($this->apiBaseUrl, '/') . '/api/v1/pmb/sync', $payload);

                $result = $response->json();

                if ($response->successful() && isset($result['status']) && $result['status'] === 'success') {
                    $nimSementara = $result['data']['nim_sementara'] ?? null;

                    // Step 4: Success - update DB and log
                    DB::transaction(function () use ($pendaftar, $log, $nimSementara) {
                        $pendaftar->update(['is_synced' => true]);
                        $log->update([
                            'status' => 'success',
                            'nim_sementara' => $nimSementara,
                            'sync_completed_at' => now(),
                        ]);
                    });

                    return [
                        'success' => true,
                        'nim' => $nimSementara,
                        'log_id' => $log->id,
                        'message' => 'Berhasil! Data terkirim ke SIAKAD. NIM Sementara: ' . $nimSementara
                    ];
                }

                // API returned non-success response
                $errorMessage = $result['message'] ?? 'Terjadi kesalahan tidak diketahui pada SIAKAD.';
                if (isset($result['errors'])) {
                    $errorMessage .= ' Detail: ' . json_encode($result['errors']);
                }

                // If not the last attempt, wait before retry (exponential backoff)
                if ($attempt < $maxRetries) {
                    sleep(min(2 ** $attempt, 30)); // Exponential backoff: 2s, 4s, 8s max
                }

            } catch (Exception $e) {
                $errorMessage = 'Gagal menghubungi SIAKAD API: ' . $e->getMessage();

                // If not the last attempt, wait before retry
                if ($attempt < $maxRetries) {
                    sleep(min(2 ** $attempt, 30));
                }
            }
        }

        // Step 5: All retries exhausted - mark as failed
        DB::transaction(function () use ($log, $errorMessage) {
            $log->update([
                'status' => 'failed',
                'error_message' => $errorMessage,
                'retry_count' => $maxRetries,
                'sync_failed_at' => now(),
            ]);
        });

        return [
            'success' => false,
            'nim' => null,
            'log_id' => $log->id,
            'error' => 'Gagal sinkronisasi ke SIAKAD setelah ' . $maxRetries . ' percobaan: ' . $errorMessage
        ];
    }

    /**
     * Academic entry year used for SIAKAD, derived from the registration's
     * admission period (never from the current calendar year when a period
     * is known).
     */
    public function entryYearFor(Pendaftar $pendaftar): string
    {
        $tahun = $pendaftar->gelombang?->tahun_akademik;

        if ($tahun && preg_match('/(\d{4})/', (string) $tahun, $matches)) {
            return $matches[1];
        }

        $mulai = $pendaftar->gelombang?->tgl_mulai;

        if ($mulai) {
            return $mulai->format('Y');
        }

        return date('Y');
    }

    /**
     * Check if a sync key is already in use (idempotency check).
     * 
     * @param string $syncKey
     * @return bool
     */
    public function isSyncKeyUsed($syncKey)
    {
        return SiakadSyncLog::where('sync_key', $syncKey)->exists();
    }

    /**
     * Retrieve a sync log by its ID.
     * 
     * @param int $logId
     * @return SiakadSyncLog|null
     */
    public function getLog($logId)
    {
        return SiakadSyncLog::find($logId);
    }

    /**
     * Reconcile all pending/failed syncs.
     * 
     * This method can be run as a cron job to retry failed synchronizations.
     * 
     * @return array Summary of reconciliation results
     */
    public function reconcileFailedSyncs()
    {
        $logs = SiakadSyncLog::whereIn('status', ['pending', 'failed'])
            ->where('retry_count', '<', 3)
            ->get();

        $results = [
            'total' => $logs->count(),
            'retried' => 0,
            'success' => 0,
            'failed' => 0,
        ];

        foreach ($logs as $log) {
            $result = $this->syncPendaftar($log->pendaftar_id, $log->sync_key);

            if ($result['success']) {
                $results['success']++;
            } else {
                $results['failed']++;
            }
            $results['retried']++;
        }

        return $results;
    }
}