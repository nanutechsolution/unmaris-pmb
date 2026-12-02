<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ImmutableValidator;
use Illuminate\Validation\Rule as BaseRule;

/**
 * Custom validation rule for NIK (Nomor Induk Kependudukan).
 * 
 * NIK format: 16 digits (for Indonesian citizens)
 * 
 * @see https://en.wikipedia.org/wiki/National_Identification_Number_(Indonesia)
 */
class NikRule implements ImmutableValidator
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
        // NIK must be 16 digits if provided
        if ($value === '' || is_null($value)) {
            // Allow null/empty for now - required depends on stage
            return;
        }

        $nik = (string) $value;

        // Remove whitespace
        $nik = preg_replace('/\s+/', '', $nik);

        // Check format: 16 digits
        if (!preg_match('/^\d{16}$/', $nik)) {
            $fail('NIK harus terdiri dari 16 digit angka.');
            return;
        }

        // NIK format validation (Indonesian NIK checksum)
        // The last digit is a check digit
        // For now, we validate the format; full checksum validation can be added later
        if (strlen($nik) === 16) {
            // Basic format check - all digits
            // Full NIK checksum: KPK (Kode Pos Koridor) calculation
            // For P1-3, we validate format only; official verification requires KEMENDIK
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
            'nik' => [new NikRule],
        ];
    }
}

/**
 * Custom validation rule for NISN (Nomor Induk Siswa Nasional).
 * 
 * NISN format: 10-12 digits (for students)
 */
class NisnRule implements ImmutableValidator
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
        // NISN must be 10-12 digits if provided
        if ($value === '' || is_null($value)) {
            // Allow null/empty - required depends on stage
            return;
        }

        $nisn = (string) $value;

        // Remove whitespace
        $nisn = preg_replace('/\s+/', '', $nisn);

        // Check format: 10-12 digits
        if (!preg_match('/^\d{10,12}$/', $nisn)) {
            $fail('NISN harus terdiri dari 10-12 digit angka.');
            return;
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
            'nisn' => new NisnRule,
        ];
    }
}