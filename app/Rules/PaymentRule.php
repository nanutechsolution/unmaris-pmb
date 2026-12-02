<?php

namespace App\Rules;

/**
 * Custom validation rules for Payment transactions.
 * 
 * Validates payment-related fields with business invariants.
 */
class PaymentRule
{
    /**
     * Validate nominal pembayaran.
     *
     * @param string|float|int $value
     * @param callable $fail
     * @return void
     */
    public static function validateNominal($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            return; // Allow null in some contexts
        }

        $nominal = (float) $value;

        if ($nominal <= 0) {
            $fail('Nominal pembayaran harus lebih besar dari nol.');
            return;
        }

        // Validasi bahwa nominal tidak memiliki angka desimal yang tidak perlu
        // (contoh: 200000.00 diterima, 200000.10 juga diterima)
        // Tidak ada batas atas spesifik karena biaya bisa berubah
    }

    /**
     * Validate reference (unique transaction reference).
     *
     * @param string $value
     * @param callable $fail
     * @param mixed $pegawaiId Pendaftar ID untuk cek duplikat (akan di-set oleh validator)
     * @return void
     */
    public static function validateReference($value, $fail, $pendaftarId = null)
    {
        if ($value === '' || is_null($value)) {
            // Reference can be null for some payment types
            return;
        }

        // Remove whitespace
        $reference = trim($value);

        if (strlen($reference) < 3) {
            $fail('Referensi transaksi terlalu pendek.');
            return;
        }

        // Check for unique reference - this will be enforced by DB and 
        // the validator needs the pendaftarId to check duplicates
        if ($pendaftarId !== null) {
            // NOTE: Duplicate check will be done in the service layer
            // because we need the database connection at validation time
        }
    }

    /**
     * Validate status pembayaran.
     *
     * @param string $value
     * @param callable $fail
     * @return void
     */
    public static function validateStatusPembayaran($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            return;
        }

        $valueLower = strtolower(trim($value));
        $validStatuses = [
            'belum_bayar',
            'menunggu_verifikasi', 
            'lunas',
            'ditolak',
            'perlu_perbaikan',
            'reject',
        ];

        if (!in_array($valueLower, $validStatuses)) {
            $fail('Status pembayaran tidak valid. Valid: belum_bayar, menunggu_verifikasi, lunas, ditolak, perlu_perbaikan, reject.');
        }
    }
}