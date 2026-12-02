<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ImmutableValidator;
use Illuminate\Validation\Rule as BaseRule;

/**
 * Custom validation rule for Tahun Lulus (Graduation Year).
 * 
 * Validates that the graduation year is logical:
 * - Must be a valid year (4 digits)
 * - Must not be in the future (beyond reasonable bounds)
 * - Must not be before a reasonable minimum year
 */
class TahunLulusRule implements ImmutableValidator
{
    /**
     * Run the validation rule.
     *
     * @param string $attribute
     * @param mixed $value
     * @param callable $fail
     * @return void
     */
    public function validate($attribute, $value, $fail)
    {
        if ($value === '' || is_null($value)) {
            // Allow null/empty - required depends on context
            return;
        }

        $tahun = (int) $value;
        $tahunSekarang = date('Y');

        // Check format: 4 digits
        if (!preg_match('/^\d{4}$/', (string) $value)) {
            $fail('Tahun lulus harus terdiri dari 4 digit angka.');
            return;
        }

        // Validasi rentang tahun
        if ($tahun < 1900) {
            $fail('Tahun lulus tidak valid (terlalu lama).');
            return;
        }

        // Tahun lulus tidak boleh melebihi tahun sekarang + 1 (for ongoing programs)
        if ($tahun > $tahunSekarang + 1) {
            $fail('Tahun lulus melebihi batas wajib. Periksa kembali tahun kelulusan.');
            return;
        }

        // Optional: Validasi bahwa tahun lulus tidak boleh jauh di depan
        // (contoh: max 5 tahun dari sekarang untuk program normal)
        if ($tahun > $tahunSekarang + 5) {
            // Hanya peringatan, bukan error, karena ada program studi yang berjangka panjang
        }
    }

    /**
     * Get the validation rules.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'tahun_lulus' => new TahunLulusRule,
        ];
    }
}