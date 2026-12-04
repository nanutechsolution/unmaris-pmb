<?php

namespace App\Support;

use Illuminate\Validation\Rule;

class ApplicationRules
{
    /** @return array<string, mixed> */
    public static function profile(?int $userId = null): array
    {
        return [
            'nik' => ['required', 'digits:16', Rule::unique('applicant_profiles', 'nik')->ignore($userId, 'user_id')],
            'nisn' => ['nullable', 'digits:10', Rule::unique('applicant_profiles', 'nisn')->ignore($userId, 'user_id')],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before_or_equal:-15 years'],
            'gender' => ['required', 'in:L,P'],
            'religion' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'regex:/^0[0-9]{9,14}$/'],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'village' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'regency' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:5', 'regex:/^\d{1,5}$/'],
        ];
    }

    /** @return array<string, mixed> */
    public static function education(): array
    {
        return [
            'school_name' => ['required', 'string', 'min:3', 'max:200'],
            'school_type' => ['required', 'in:SMA,SMK,MA,Paket C,Lainnya'],
            'graduation_year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'school_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, mixed> */
    public static function family(): array
    {
        return [
            'father_name' => ['required', 'string', 'min:2', 'max:150'],
            'father_nik' => ['nullable', 'digits:16'],
            'father_status' => ['required', 'in:alive,deceased'],
            'father_education' => ['required', 'string', 'max:50'],
            'father_occupation' => ['required', 'string', 'max:100'],
            'mother_name' => ['required', 'string', 'min:2', 'max:150'],
            'mother_nik' => ['nullable', 'digits:16'],
            'mother_status' => ['required', 'in:alive,deceased'],
            'mother_education' => ['required', 'string', 'max:50'],
            'mother_occupation' => ['required', 'string', 'max:100'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'string', 'max:50'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'guardian_occupation' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, mixed> */
    public static function choices(int $periodId): array
    {
        return [
            'admission_path_id' => ['required', Rule::exists('admission_paths', 'id')->where('is_active', true)],
            'admission_wave_id' => ['nullable', Rule::exists('admission_waves', 'id')->where('admission_period_id', $periodId)],
            'study_program_choice_1_id' => ['required', Rule::exists('study_programs', 'id')->where('is_active', true)],
            'study_program_choice_2_id' => ['nullable', 'different:study_program_choice_1_id', Rule::exists('study_programs', 'id')->where('is_active', true)],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 angka.',
            'nik.unique' => 'NIK sudah digunakan pendaftar lain.',
            'nisn.digits' => 'NISN harus tepat 10 angka.',
            'nisn.unique' => 'NISN sudah digunakan pendaftar lain.',
            'birth_date.required' => 'Silakan pilih tanggal lahir Anda.',
            'birth_date.date' => 'Tanggal yang Anda pilih tidak valid. Silakan periksa kembali.',
            'birth_date.before_or_equal' => 'Usia minimal pendaftar adalah 15 tahun.',
            'province.required' => 'Silakan pilih provinsi.',
            'regency.required' => 'Silakan pilih kabupaten/kota.',
            'district.required' => 'Silakan pilih kecamatan.',
            'village.required' => 'Silakan pilih desa/kelurahan.',
            'postal_code.max' => 'Kode Pos maksimal 5 digit.',
            'postal_code.regex' => 'Kode Pos hanya boleh berisi angka (maksimal 5 digit).',
            'phone.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
            'address.min' => 'Alamat terlalu singkat. Tulis alamat lengkap.',
            'study_program_choice_2_id.different' => 'Pilihan kedua harus berbeda dari pilihan pertama.',
        ];
    }
}
