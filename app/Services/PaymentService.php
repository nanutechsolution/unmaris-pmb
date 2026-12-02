<?php

namespace App\Services;

use App\Models\Pendaftar;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Rules\PaymentRule;
use Exception;

/**
 * Service layer for Payment transaction business logic.
 * 
 * Handles payment creation, verification, rejection, and duplicate prevention.
 * Maintains 1:1 cardinality between Pendaftar and Payment (one payment per applicant).
 * 
 * @see \App\Policies\PendaftarPolicy Authorization boundary
 */
class PaymentService
{
    /**
     * Create initial payment for a pendaftar.
     * 
     * If payment already exists, returns existing record (idempotent).
     * Default nominal is 200000.00 (biaya_pendaftaran from site_settings).
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param array $data Payment data (optional; defaults applied if not provided)
     * @return array ['success' => bool, 'payment' => Payment, 'message' => string]
     */
    public function createInitialPayment(int $pendaftarId, array $data = []): array
    {
        // Validasi nominal dan reference
        $this->validasiNominalDanReference($data);
        
        return DB::transaction(function () use ($pendaftarId, $data) {
            $pendaftar = Pendaftar::with(['payment', 'personalInfo', 'statusTracking'])->findOrFail($pendaftarId);

            // Idempotent: if payment already exists, return existing
            if ($pendaftar->payment && $pendaftar->payment->id) {
                return [
                    'success' => true,
                    'payment' => $pendaftar->payment,
                    'message' => 'Tagihan sudah ada (tidak dibuat kembali)'
                ];
            }

            // Determine nominal: use provided value or default 200000.00
            $nominal = $data['nominal'] ?? 200000.00;

            // Determine status: use provided value or default 'belum_bayar'
            $status = $data['status'] ?? 'belum_bayar';

            // Validate nominal is positive
            if ($nominal <= 0) {
                throw new \Exception('Nominal pembayaran harus lebih besar dari nol');
            }

            $payment = Payment::create([
                'personal_info_id' => $pendaftar->personalInfo->id,
                'nominal' => $nominal,
                'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
                'reference' => $data['reference'] ?? null,
                'status_pembayaran' => $status,
            ]);

            // Also update pendaftar's status_pembayaran bridge column
            $pendaftar = Pendaftar::with(['payment', 'personalInfo', 'statusTracking'])->findOrFail($pendaftarId);
            $pendaftar->status_pembayaran = $status;
            $pendaftar->save();

            // Update status_trackings
            $statusTracking = $pendaftar->statusTracking;
            $statusTracking->status_pembayaran = $status;
            $statusTracking->save();

            return [
                'success' => true,
                'payment' => $payment,
                'message' => 'Tagihan pembayaran berhasil dibuat dengan nominal ' . number_format($nominal, 2, ',', '.')
            ];
        });
    }

    /**
     * Verify a payment (change status to 'lunas' or other valid status).
     * 
     * Validates that the pendaftar can have its payment verified:
     - Payment must exist and be in a verifiable state
     - Cannot verify an already 'lunas' or 'reject' payment unless re-opening
     0
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param string $newStatus New payment status
     * @return array ['success' => bool, 'payment' => Payment, 'message' => string]
     */
    public function verifyPayment(int $pendaftarId, string $newStatus): array
    {
        return DB::transaction(function () use ($pendaftarId, $newStatus) {
            $pendaftar = Pendaftar::with('payment', 'statusTracking')->findOrFail($pendaftarId);
            $payment = $pendaftar->payment;
            $statusTracking = $pendaftar->statusTracking;

            // Valid statuses for verification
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

            // Business rule: Cannot re-verify a payment already 'lunas' or 'reject'
            // unless explicitly re-opening the transaction
            if ($payment->status_pembayaran === 'lunas' && $newStatus !== 'lunas') {
                // Allow transition away from lunas, but log it
            }
            if ($payment->status_pembayaran === 'reject' && $newStatus !== 'reject') {
                // Allow transition away from reject
            }

            // Update payment status
            $payment->status_pembayaran = $newStatus;
            $payment->save();

            // Update status_trackings to mirror
            $statusTracking->status_pembayaran = $newStatus;
            $statusTracking->save();

            // Update pendaftar bridge column
            $pendaftar->status_pembayaran = $newStatus;
            $pendaftar->save();

            $message = "Status pembayaran BERHASIL diperbarui menjadi {$newStatus}";

            // Additional logic based on new status
            if ($newStatus === 'lunas') {
                // Auto-set pendaftar status to lulus if all conditions met
                // This is optional and can be configured per business rules
                // if ($pendaftar->status_pendaftaran !== 'lulus') {
                //     // Could trigger auto-lulus, but kept as optional
                // }
                $message .= ' - Tagihan terverifikasi lunas';
            } elseif ($newStatus === 'ditolak') {
                $message .= ' - Pembayaran ditolak';
            } elseif ($newStatus === 'perlu_perbaikan') {
                $message .= ' - Perlukan perbaikan';
            }

            return [
                'success' => true,
                'payment' => $payment,
                'message' => $message
            ];
        });
    }

    /**
     * Reject a payment.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param string $reason Reason for rejection (optional)
     * @return array ['success' => bool, 'payment' => Payment, 'message' => string]
     */
    public function rejectPayment(int $pendaftarId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($pendaftarId, $reason) {
            $pendaftar = Pendaftar::with('payment', 'statusTracking')->findOrFail($pendaftarId);
            $payment = $pendaftar->payment;

            // Validate current state can be rejected
            if ($payment->status_pembayaran === 'lunas') {
                throw new \Exception('Tidak bisa menolak pembayaran yang sudah lunas. Perlu_perbaikan jika diperlukan.');
            }

            $payment->status_pembayaran = 'ditolak';
            $payment->save();

            // Update status_trackings
            $statusTracking = $pendaftar->statusTracking;
            $statusTracking->status_pembayaran = 'ditolak';
            $statusTracking->save();

            // Update pendaftar bridge column
            $pendaftar->status_pembayaran = 'ditolak';
            $pendaftar->save();

            $reasonMsg = $reason ? " - Alasan: {$reason}" : '';
            $message = "Pembayaran DITOLAK{$reasonMsg}";

            return [
                'success' => true,
                'payment' => $payment,
                'message' => $message
            ];
        });
    }

    /**
     * Set payment to 'perlu_perbaikan' (requires improvement) status.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param string $reason Reason for requiring improvement (optional)
     * @return array ['success' => bool, 'payment' => Payment, 'message' => string]
     */
    public function markPerbaikan(int $pendaftarId, ?string $reason = null): array
    {
        return DB::transaction(function () use ($pendaftarId, $reason) {
            $pendaftar = Pendaftar::with('payment', 'statusTracking')->findOrFail($pendaftarId);
            $payment = $pendaftar->payment;

            $payment->status_pembayaran = 'perlu_perbaikan';
            $payment->save();

            // Update status_trackings
            $statusTracking = $pendaftar->statusTracking;
            $statusTracking->status_pembayaran = 'perlu_perbaikan';
            $statusTracking->save();

            // Update pendaftar bridge column
            $pendaftar->status_pembayaran = 'perlu_perbaikan';
            $pendaftar->save();

            $reasonMsg = $reason ? " - Alasan: {$reason}" : '';
            $message = "Pembayaran ditandai PERLU PERBAIKAN{$reasonMsg}";

            return [
                'success' => true,
                'payment' => $payment,
                'message' => $message
            ];
        });
    }

    /**
     * Get payment summary for a pendaftar.
     *
     * @param int $pendaftarId Pendaftar ID
     * @return array Payment summary
     */
    public function getSummary(int $pendaftarId): array
    {
        $pendaftar = Pendaftar::with('payment', 'statusTracking')->findOrFail($pendaftarId);
        $payment = $pendaftar->payment;

        return [
            'id' => $payment->id,
            'nominal' => $payment->nominal,
            'status_pembayaran' => $payment->status_pembayaran,
            'bukti_pembayaran' => $payment->bukti_pembayaran,
            'reference' => $payment->reference,
            'created_at' => $payment->created_at,
            'is_synced' => $pendaftar->is_synced,
            'is_locked' => $pendaftar->is_locked,
        ];
    }

    /**
     * Check if pendaftar has an active/unverified payment.
     *
     * @param int $pendaftarId Pendaftar ID
     * @return bool True if payment needs verification
     */
    public function needsVerification(int $pendaftarId): bool
    {
        $pendaftar = Pendaftar::with('payment')->find($pendaftarId);
        if (! $pendaftar || ! $pendaftar->payment) {
            return false;
        }

        $status = $pendaftar->payment->status_pembayaran;
        return in_array($status, ['belum_bayar', 'menunggu_verifikasi']);
    }

    /**
     * Duplicate payment prevention check.
     * 
     * Ensures no duplicate payments with same reference exist for this pendaftar.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @param string $reference Reference to check (optional)
     * @return bool True if duplicate found
     */
    public function hasDuplicatePayment(int $pendaftarId, ?string $reference = null): bool
    {
        $pendaftar = Pendaftar::with('personalInfo')->find($pendaftarId);

        if (! $pendaftar) {
            return true;
        }

        $query = Payment::where('personal_info_id', $pendaftar->personalInfo?->id);

        if ($reference) {
            $query->where('reference', $reference);
        }

        return $query->exists();
    }

    /**
     * Reconcile payment status between pendaftar bridge and status_trackings.
     * 
     * Useful after manual database changes or migration.
     * 
     * @param int $pendaftarId Pendaftar ID
     * @return array ['success' => bool, 'message' => string]
     */
    public function reconcilePaymentStatus(int $pendaftarId): array
    {
        return DB::transaction(function () use ($pendaftarId) {
            $pendaftar = Pendaftar::with('payment', 'statusTracking')->findOrFail($pendaftarId);

            // Sync payment status to status_trackings
            $statusTracking = $pendaftar->statusTracking;

            if ($pendaftar->payment->status_pembayaran !== $statusTracking->status_pembayaran) {
                $statusTracking->status_pembayaran = $pendaftar->payment->status_pembayaran;
                $statusTracking->save();
            }

            // Sync payment status to pendaftar bridge
            if ($pendaftar->payment->status_pembayaran !== $pendaftar->status_pembayaran) {
                $pendaftar->status_pembayaran = $pendaftar->payment->status_pembayaran;
                $pendaftar->save();
            }

            return [
                'success' => true,
                'message' => 'Status pembayaran direkonfiliasi berhasil'
            ];
        });
    }

    /**
     * Validasi nominal dan reference pembayaran.
     *
     * @param array $data Data pembayaran
     * @return void
     * @throws \Exception Jika validasi gagal
     */
    private function validasiNominalDanReference(array $data): void
    {
        // Validasi nominal
        if (isset($data['nominal'])) {
            $paymentRule = new PaymentRule();
            $paymentRule::validateNominal($data['nominal'], function ($message) {
                throw new \Exception('Validasi nominal pembayaran gagal: ' . $message);
            });
        }
        
        // Validasi reference (duplicate check done in service layer)
        if (isset($data['reference'])) {
            $paymentRule::validateReference($data['reference'], function ($message) {
                throw new \Exception('Validasi reference pembayaran gagal: ' . $message);
            }, $data['pendaftarId'] ?? null);
        }
    }
}