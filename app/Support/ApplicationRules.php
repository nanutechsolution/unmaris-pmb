<?php

namespace App\Support;

use App\Enums\RegistrationSource;
use App\Models\AdmissionWave;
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
            'admission_wave_id' => ['nullable', Rule::in(self::openWaveIds($periodId))],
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
            'phone.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'phone.regex' => 'Nomor HP/WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.',
            'address.min' => 'Alamat sesuai KTP terlalu singkat. Tulis alamat lengkap sesuai KTP.',
            'study_program_choice_2_id.different' => 'Pilihan kedua harus berbeda dari pilihan pertama.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin harus dipilih dari pilihan yang tersedia.',
            'religion.required' => 'Agama wajib dipilih.',
            'address.required' => 'Alamat sesuai KTP wajib diisi.',
            'school_name.required' => 'Nama sekolah wajib diisi.',
            'school_type.required' => 'Jenis sekolah wajib dipilih.',
            'graduation_year.required' => 'Tahun lulus wajib diisi.',
            'father_name.required' => 'Nama ayah wajib diisi.',
            'father_status.required' => 'Status ayah wajib dipilih.',
            'father_education.required' => 'Pendidikan ayah wajib diisi.',
            'father_occupation.required' => 'Pekerjaan ayah wajib diisi.',
            'mother_name.required' => 'Nama ibu wajib diisi.',
            'mother_status.required' => 'Status ibu wajib dipilih.',
            'mother_education.required' => 'Pendidikan ibu wajib diisi.',
            'mother_occupation.required' => 'Pekerjaan ibu wajib diisi.',
            'admission_path_id.required' => 'Jalur penerimaan wajib dipilih.',
            'study_program_choice_1_id.required' => 'Pilihan program studi pertama wajib dipilih.',
            'registration_source.required' => 'Sumber informasi wajib dipilih.',
            'registration_source_notes.required' => 'Keterangan sumber informasi wajib diisi untuk pilihan Lainnya.',
            'admission_wave_id.in' => 'Gelombang yang dipilih tidak aktif atau sudah di luar jadwal pendaftaran.',
        ];
    }

    /**
     * Indonesian field names for validation messages, so default Laravel
     * messages read e.g. "Tempat lahir wajib diisi." instead of using the
     * raw English field name ("birth place wajib diisi.").
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'nisn' => 'NISN',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'religion' => 'Agama',
            'phone' => 'Nomor HP/WhatsApp',
            'address' => 'Alamat sesuai KTP',
            'village' => 'Desa/Kelurahan',
            'district' => 'Kecamatan',
            'regency' => 'Kabupaten/Kota',
            'province' => 'Provinsi',
            'postal_code' => 'Kode pos',
            'school_name' => 'Nama sekolah',
            'school_type' => 'Jenis sekolah',
            'graduation_year' => 'Tahun lulus',
            'school_address' => 'Alamat sekolah',
            'father_name' => 'Nama ayah',
            'father_nik' => 'NIK ayah',
            'father_status' => 'Status ayah',
            'father_education' => 'Pendidikan ayah',
            'father_occupation' => 'Pekerjaan ayah',
            'mother_name' => 'Nama ibu',
            'mother_nik' => 'NIK ibu',
            'mother_status' => 'Status ibu',
            'mother_education' => 'Pendidikan ibu',
            'mother_occupation' => 'Pekerjaan ibu',
            'guardian_name' => 'Nama wali',
            'guardian_relation' => 'Hubungan wali',
            'guardian_phone' => 'Telepon wali',
            'guardian_occupation' => 'Pekerjaan wali',
            'admission_path_id' => 'Jalur penerimaan',
            'admission_wave_id' => 'Gelombang',
            'study_program_choice_1_id' => 'Pilihan program studi pertama',
            'study_program_choice_2_id' => 'Pilihan program studi kedua',
            'registration_source' => 'Sumber informasi',
            'registration_source_notes' => 'Keterangan sumber informasi',
            'referrer_name' => 'Nama pemberi referensi',
            'referral_category_id' => 'Kategori pemberi referensi',
            'referrer_identity' => 'Nomor kontak pemberi referensi',
            'referrer_internal_id' => 'Identitas internal pemberi referensi (NIM/NIP)',
            'referrer_notes' => 'Catatan referensi',
        ];
    }

    /**
     * Stage-2 rules: path/programs plus registration source and referrer.
     * Availability of the chosen programs on the path is additionally
     * enforced in ApplicationService::startApplication().
     *
     * @return array<string, mixed>
     */
    public static function start(int $periodId, ?string $source = null): array
    {
        return [
            'admission_path_id' => ['required', Rule::exists('admission_paths', 'id')->where('is_active', true)],
            'admission_wave_id' => ['nullable', Rule::in(self::openWaveIds($periodId))],
            'study_program_choice_1_id' => ['required', Rule::exists('study_programs', 'id')->where('is_active', true)],
            'study_program_choice_2_id' => ['nullable', 'different:study_program_choice_1_id', Rule::exists('study_programs', 'id')->where('is_active', true)],
            'registration_source' => ['required', Rule::in(collect(RegistrationSource::cases())->pluck('value')->all())],
            'registration_source_notes' => [
                $source === RegistrationSource::Lainnya->value ? 'required' : 'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /** @return array<int, int> */
    private static function openWaveIds(int $periodId): array
    {
        return AdmissionWave::query()
            ->where('admission_period_id', $periodId)
            ->open()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
