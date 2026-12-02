<?php

namespace App\Rules;

/**
 * Custom validation rules for Selection/Seleksi results.
 * 
 * Validates selection result fields with business invariants.
 * Does NOT create new passing grades or scoring formulas.
 */
class SelectionRule
{
    /**
     * Validate nilai ujian (ujian written).
     *
     * @param string|int $value
     * @param callable $fail
     * @return void
     */
    public static function validateNilaiUjian($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            // Nilai ujian bisa null jika belum diinput
            return;
        }

        $nilai = (int) $value;

        if ($nilai < 0 || $nilai > 100) {
            $fail('Nilai ujian harus antara 0 dan 100.');
            return;
        }
    }

    /**
     * Validate nilai wawancara (interview score).
     *
     * @param string|int $value
     * @param callable $fail
     * @return void
     */
    public static function validateNilaiWawancara($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            // Nilai wawancara bisa null jika belum diinput
            return;
        }

        $nilai = (int) $value;

        if ($nilai < 0 || $nilai > 100) {
            $fail('Nilai wawancara harus antara 0 dan 100.');
            return;
        }
    }

    /**
     * Validate that at least one score is present.
     *
     * @param string|int|null $nilaiUjian
     * @param string|int|null $nilaiWawancara
     * @param callable $fail
     * @return void
     */
    public static function validateAtLeastOneScore($nilaiUjian, $nilaiWawancara, $fail)
    {
        $hasUjian = !is_null($nilaiUjian);
        $hasWawancara = !is_null($nilaiWawancara);

        if (! $hasUjian && ! $hasWawancara) {
            $fail('Minimal salah satu nilai (ujian atau wawancara) harus diinput.');
        }
    }

    /**
     * Validate jadwal ujian date.
     *
     * @param string $value
     * @param callable $fail
     * @return void
     */
    public static function validateJadwalUjian($value, $fail)
    {
        if ($value === '' || is_null($value)) {
            // Jadwal ujian bisa null
            return;
        }

        // Validasi format tanggal
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $fail('Jadwal ujian harus dalam format YYYY-MM-DD.');
            return;
        }

        // Validasi bahwa tanggal sudah lewat (jadwal ujian sudah lewat atau sekarang)
        // atau masih akan datang (tergantung konteks)
        $tanggal = \DateTime::createFromFormat('Y-m-d', $value);
        if (! $tanggal) {
            $fail('Tanggal jadwal ujian tidak valid.');
            return;
        }
    }

    /**
     * Validate that selection result has required data.
     *
     * @param array $data Array with jadwal_ujian, nilai_ujian, etc.
     * @param callable $fail
     * @return void
     */
    public static function validateSelectionDataCompleteness($data, $fail)
    {
        $hasUjian = !is_null($data['nilai_ujian'] ?? null);
        $hasWawancara = !is_null($data['nilai_wawancara'] ?? null);
        $hasJadwal = !is_null($data['jadwal_ujian'] ?? null);

        if (! $hasUjian && ! $hasWawancara) {
            $fail('Minimal salah satu nilai (ujian atau wawancara) harus diinput.');
        }

        if (! $hasJadwal) {
            $fail('Jadwal ujian wajib diinput.');
        }
    }
}