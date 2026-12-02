<?php

namespace App\Rules;

/**
 * Custom validation rules for Family Information (Keluarga).
 * 
 * Validates parent information fields with proper handling of
 * deceased parents and optional fields.
 */
class KeluargaRule
{
    /**
     * Validate status Ayah/Ibu.
     *
     * @param string $value
     * @param callable $fail
     * @return void
     */
    public static function validateStatusOrtu($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            return; // Allow null
        }

        $value = strtolower(trim($value));
        if (!in_array($value, ['hidup', 'meninggal'])) {
            $fail('Status orang tua harus "Hidup" atau "Meninggal".');
        }
    }

    /**
     * Validate NIK Ayah/Ibu (16 digits if parent is alive).
     *
     * @param string $value
     * @param callable $fail
     * @return void
     */
    public static function validateNikOrtu($value, $fail, $statusOrtu)
    {
        if ($value === '' || is_null($value)) {
            // If parent is deceased, NIK can be null
            if (strtolower(trim($statusOrtu ?? '')) === 'meninggal') {
                return;
            }
            // If parent is alive, NIK is required
            $fail('NIK ayah/ibu wajib diisi jika orang tua hidup.');
            return;
        }

        $nik = preg_replace('/\s+/', '', $value);

        // If parent is alive, NIK must be 16 digits
        if (strtolower(trim($statusOrtu ?? '')) === 'hidup') {
            if (!preg_match('/^\d{16}$/', $nik)) {
                $fail('NIK ayah/ibu harus terdiri dari 16 digit angka jika orang tua hidup.');
            }
        }
        // If parent is deceased, NIK should be null or empty (already handled above)
    }

    /**
     * Validate pekerjaan (job) field.
     *
     * @param string $value
     * @param callable $fail
     * @return void
     */
    public static function validatePekerjaan($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            // Job can be optional
            return;
        }

        // Remove extra whitespace
        $value = trim($value);

        if (strlen($value) < 2) {
            $fail('Pekerjaan terlalu pendek.');
        }
    }
}