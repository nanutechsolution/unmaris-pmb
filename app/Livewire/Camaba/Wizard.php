<?php

namespace App\Livewire\Camaba;

use App\Enums\ApplicationStatus;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\StudyProgram;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\WilayahService;
use App\Support\ApplicationRules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;

#[Layout('layouts.camaba')]
class Wizard extends CamabaComponent
{
    public int $step = 1;

    public bool $readOnly = false;

    public string $nik = '';

    public string $nisn = '';

    public string $birth_place = '';

    public string $birth_date = '';

    public string $birth_day = '';

    public string $birth_month = '';

    public string $birth_year = '';

    public string $gender = '';

    public string $religion = '';

    public string $phone = '';

    public string $address = '';

    public string $village = '';

    public string $district = '';

    public string $regency = '';

    public string $province = '';

    public string $postal_code = '';

    public array $provinces = [];

    public array $regencies = [];

    public array $districts = [];

    public array $villages = [];

    public string $school_name = '';

    public string $school_type = '';

    public string $graduation_year = '';

    public string $school_address = '';

    public string $father_name = '';

    public string $father_nik = '';

    public string $father_status = 'alive';

    public string $father_education = '';

    public string $father_occupation = '';

    public string $mother_name = '';

    public string $mother_nik = '';

    public string $mother_status = 'alive';

    public string $mother_education = '';

    public string $mother_occupation = '';

    public string $guardian_name = '';

    public string $guardian_relation = '';

    public string $guardian_phone = '';

    public string $guardian_occupation = '';

    public ?int $admission_path_id = null;

    public ?int $admission_wave_id = null;

    public ?int $study_program_choice_1_id = null;

    public ?int $study_program_choice_2_id = null;

    public array $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public int $tahun_terbaru;

    public int $tahun_awal;

    public function mount(): void
    {
        // Opening the form is the explicit act of starting registration,
        // so this page (and only this page) may create the draft. The draft
        // starts without path/wave/program choices; those are only filled
        // when the applicant saves step 4.
        $this->mountWithDraft();

        if (! $this->application) {
            $this->loadAddressOptions();

            return;
        }

        $this->readOnly = $this->application->status !== ApplicationStatus::Draft;
        $this->fillFromApplication();

        // Muat ulang pilihan wilayah setelah data lama dimasukkan agar
        // kabupaten/kecamatan/desa yang tersimpan tetap muncul saat edit.
        $this->loadAddressOptions();
    }

    public function updatedProvince($value, $nestedKey = null): void
    {
        $this->regency = '';
        $this->district = '';
        $this->village = '';
        $this->postal_code = '';

        $this->regencies = $value !== '' ? $this->addressOptionsRegencies($value) : [];
        $this->districts = [];
        $this->villages = [];
    }

    public function updatedRegency($value, $nestedKey = null): void
    {
        $this->district = '';
        $this->village = '';
        $this->postal_code = '';

        $this->districts = $value !== '' ? $this->addressOptionsDistricts($value) : [];
        $this->villages = [];
    }

    public function updatedDistrict($value, $nestedKey = null): void
    {
        $this->village = '';
        $this->postal_code = '';

        $this->villages = $value !== '' ? $this->addressOptionsVillages($value) : [];
    }

    public function updatedVillage($value, $nestedKey = null): void
    {
        $this->postal_code = (string) ($this->addressPostalCodeFor($value) ?? '');
    }

    private function loadAddressOptions(): void
    {
        $this->provinces = $this->addressOptionsProvinces();

        $this->regencies = $this->province !== '' ? $this->addressOptionsRegencies($this->province) : [];
        $this->districts = $this->regency !== '' ? $this->addressOptionsDistricts($this->regency) : [];
        $this->villages = $this->district !== '' ? $this->addressOptionsVillages($this->district) : [];
    }

    /** @return array<int, array{code: string, name: string}> */
    private function addressOptionsProvinces(): array
    {
        return WilayahProvince::query()
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (WilayahProvince $province) => ['code' => $province->code, 'name' => $province->name])
            ->all();
    }

    /** @return array<int, array{code: string, name: string}> */
    private function addressOptionsRegencies(string $provinceName): array
    {
        $province = WilayahProvince::query()->where('name', $provinceName)->first();

        if ($province === null) {
            return [];
        }

        return WilayahRegency::query()
            ->where('province_code', $province->code)
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (WilayahRegency $regency) => ['code' => $regency->code, 'name' => $regency->name])
            ->all();
    }

    /** @return array<int, array{code: string, name: string}> */
    private function addressOptionsDistricts(string $regencyName): array
    {
        $regencyQuery = WilayahRegency::query()->where('name', $regencyName);

        $province = $this->selectedProvince();
        if ($province !== null) {
            $regencyQuery->where('province_code', $province->code);
        }

        $regency = $regencyQuery->first();

        if ($regency === null) {
            return [];
        }

        return WilayahDistrict::query()
            ->where('regency_code', $regency->code)
            ->orderBy('name')
            ->get(['code', 'name'])
            ->map(fn (WilayahDistrict $district) => ['code' => $district->code, 'name' => $district->name])
            ->all();
    }

    /** @return array<int, array{code: string, name: string, postal_code: ?string}> */
    private function addressOptionsVillages(string $districtName): array
    {
        $district = $this->selectedDistrict($districtName);

        if ($district === null) {
            return [];
        }

        return WilayahVillage::query()
            ->where('district_code', $district->code)
            ->orderBy('name')
            ->get(['code', 'name', 'postal_code'])
            ->map(fn (WilayahVillage $village) => [
                'code' => $village->code,
                'name' => $village->name,
                'postal_code' => $village->postal_code,
            ])
            ->all();
    }

    private function addressPostalCodeFor(?string $villageName): ?string
    {
        if ($villageName === null || $villageName === '') {
            return null;
        }

        $village = collect($this->villages)->firstWhere('name', $villageName);

        if ($village !== null) {
            return $village['postal_code'];
        }

        // Cari di dalam kecamatan terpilih agar nama desa yang sama di
        // kecamatan lain tidak mengambil kode pos yang salah.
        $district = $this->selectedDistrict($this->district);

        if ($district !== null) {
            return WilayahVillage::query()
                ->where('district_code', $district->code)
                ->where('name', $villageName)
                ->value('postal_code');
        }

        return app(WilayahService::class)->resolvePostalCode($villageName);
    }

    private function selectedProvince(): ?WilayahProvince
    {
        if ($this->province === '') {
            return null;
        }

        return WilayahProvince::query()->where('name', $this->province)->first();
    }

    private function selectedRegency(): ?WilayahRegency
    {
        if ($this->regency === '') {
            return null;
        }

        $query = WilayahRegency::query()->where('name', $this->regency);

        $province = $this->selectedProvince();
        if ($province !== null) {
            $query->where('province_code', $province->code);
        }

        return $query->first();
    }

    private function selectedDistrict(?string $districtName = null): ?WilayahDistrict
    {
        $name = $districtName ?? $this->district;

        if ($name === '') {
            return null;
        }

        $query = WilayahDistrict::query()->where('name', $name);

        $regency = $this->selectedRegency();
        if ($regency !== null) {
            $query->where('regency_code', $regency->code);
        }

        return $query->first();
    }

    private function fillFromApplication(): void
    {
        $profile = $this->application->profile;
        $education = $this->application->education;
        $family = $this->application->family;

        $this->nik = (string) ($profile?->nik ?? '');
        $this->nisn = (string) ($profile?->nisn ?? '');
        $this->birth_place = (string) ($profile?->birth_place ?? '');
        if ($profile?->birth_date) {
            $d = (int) $profile->birth_date->format('d');
            $m = (int) $profile->birth_date->format('m');
            $y = (int) $profile->birth_date->format('Y');
            $this->birth_day = str_pad($d, 2, '0', STR_PAD_LEFT);
            $this->birth_month = str_pad($m, 2, '0', STR_PAD_LEFT);
            $this->birth_year = (string) $y;
            $this->birth_date = $profile->birth_date->format('Y-m-d');
        } elseif ($profile?->birth_day && $profile?->birth_month && $profile?->birth_year) {
            $this->birth_day = $profile->birth_day;
            $this->birth_month = $profile->birth_month;
            $this->birth_year = $profile->birth_year;
            $this->birth_date = $profile->birth_year.'-'.$profile->birth_month.'-'.$profile->birth_day;
        } else {
            $this->birth_day = '';
            $this->birth_month = '';
            $this->birth_year = '';
            $this->birth_date = '';
        }
        $this->gender = (string) ($profile?->gender ?? '');
        $this->religion = (string) ($profile?->religion ?? '');
        $this->phone = (string) ($profile?->phone ?? auth()->user()->nomor_hp ?? '');
        $this->address = (string) ($profile?->address ?? '');
        $this->village = (string) ($profile?->village ?? '');
        $this->district = (string) ($profile?->district ?? '');
        $this->regency = (string) ($profile?->regency ?? '');
        $this->province = (string) ($profile?->province ?? '');
        $this->postal_code = (string) ($profile?->postal_code ?? '');

        $this->school_name = (string) ($education?->school_name ?? '');
        $this->school_type = (string) ($education?->school_type ?? '');
        $this->graduation_year = (string) ($education?->graduation_year ?? '');
        $this->school_address = (string) ($education?->school_address ?? '');

        $this->father_name = (string) ($family?->father_name ?? '');
        $this->father_nik = (string) ($family?->father_nik ?? '');
        $this->father_status = (string) ($family?->father_status ?? 'alive');
        $this->father_education = (string) ($family?->father_education ?? '');
        $this->father_occupation = (string) ($family?->father_occupation ?? '');
        $this->mother_name = (string) ($family?->mother_name ?? '');
        $this->mother_nik = (string) ($family?->mother_nik ?? '');
        $this->mother_status = (string) ($family?->mother_status ?? 'alive');
        $this->mother_education = (string) ($family?->mother_education ?? '');
        $this->mother_occupation = (string) ($family?->mother_occupation ?? '');
        $this->guardian_name = (string) ($family?->guardian_name ?? '');
        $this->guardian_relation = (string) ($family?->guardian_relation ?? '');
        $this->guardian_phone = (string) ($family?->guardian_phone ?? '');
        $this->guardian_occupation = (string) ($family?->guardian_occupation ?? '');

        $this->admission_path_id = $this->application->admission_path_id;
        $this->admission_wave_id = $this->application->admission_wave_id;
        $this->study_program_choice_1_id = $this->application->study_program_choice_1_id;
        $this->study_program_choice_2_id = $this->application->study_program_choice_2_id;
    }

    public function saveProfile(): void
    {
        $this->guardWritable();

        // Nilai mentah dipakai agar rule `required` tetap bisa membedakan
        // tanggal yang belum diisi sama sekali dengan yang belum lengkap.
        $this->birth_date = $this->rawBirthDate();

        $rules = ApplicationRules::profile(auth()->id());
        $rules['birth_date'] = [
            'required',
            function (string $attribute, mixed $value, \Closure $fail): void {
                $error = $this->birthDateError();

                if ($error !== null) {
                    $fail($error);
                }
            },
        ];

        $validated = $this->validate($rules, ApplicationRules::messages(), ApplicationRules::attributes());

        $this->assertAddressSelection($validated);

        $validated['birth_date'] = $this->composeBirthDate();

        app(ApplicationService::class)->saveProfile($this->application, $validated);

        $this->refreshApplication();
        $this->step = 2;
        $this->dispatch('saved');
    }

    /**
     * Nilai gabungan untuk keperluan rule `required`. String kosong hanya
     * dihasilkan bila ketiga dropdown benar-benar belum dipilih.
     */
    private function rawBirthDate(): string
    {
        if ($this->birth_day === '' && $this->birth_month === '' && $this->birth_year === '') {
            return '';
        }

        return $this->birth_year.'-'.$this->birth_month.'-'.$this->birth_day;
    }

    /**
     * Validasi tanggal lahir dari tiga dropdown: kelengkapan, rentang,
     * validitas kalender (termasuk tahun kabisat), dan usia minimal.
     */
    private function birthDateError(): ?string
    {
        $day = trim((string) $this->birth_day);
        $month = trim((string) $this->birth_month);
        $year = trim((string) $this->birth_year);

        if ($day === '' || $month === '' || $year === '') {
            return 'Tanggal lahir belum lengkap. Silakan pilih tanggal, bulan, dan tahun.';
        }

        if (! ctype_digit($day) || ! ctype_digit($month) || ! ctype_digit($year)) {
            return 'Tanggal yang Anda pilih tidak valid. Silakan periksa kembali.';
        }

        $day = (int) $day;
        $month = (int) $month;
        $year = (int) $year;

        if (
            $year < 1900
            || $year > (int) date('Y')
            || $month < 1
            || $month > 12
            || $day < 1
            || $day > 31
            || ! checkdate($month, $day, $year)
        ) {
            return 'Tanggal yang Anda pilih tidak valid. Silakan periksa kembali.';
        }

        $birthDate = sprintf('%04d-%02d-%02d', $year, $month, $day);

        if ($birthDate > now()->subYears(15)->toDateString()) {
            return 'Usia minimal pendaftar adalah 15 tahun.';
        }

        return null;
    }

    private function composeBirthDate(): string
    {
        return sprintf(
            '%04d-%02d-%02d',
            (int) $this->birth_year,
            (int) $this->birth_month,
            (int) $this->birth_day,
        );
    }

    /**
     * Validates the administrative area chain (provinsi -> kabupaten/kota ->
     * kecamatan -> desa/kelurahan) against the locally synced master data.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertAddressSelection(array $data): void
    {
        $errors = [];

        $province = WilayahProvince::query()->where('name', (string) $data['province'])->first();
        if ($province === null) {
            $errors['province'] = 'Provinsi tidak valid. Silakan pilih provinsi dari daftar wilayah Indonesia.';
        }

        // Setiap tingkat dicari di dalam induknya masing-masing agar nilai
        // kiriman pengguna tidak bisa memanipulasi relasi wilayah.
        $regency = $province !== null
            ? WilayahRegency::query()
                ->where('province_code', $province->code)
                ->where('name', (string) $data['regency'])
                ->first()
            : null;
        if ($regency === null) {
            $errors['regency'] = 'Kabupaten/Kota tidak valid untuk provinsi yang dipilih. Silakan pilih dari daftar.';
        }

        $district = $regency !== null
            ? WilayahDistrict::query()
                ->where('regency_code', $regency->code)
                ->where('name', (string) $data['district'])
                ->first()
            : null;
        if ($district === null) {
            $errors['district'] = 'Kecamatan tidak valid untuk kabupaten/kota yang dipilih. Silakan pilih dari daftar.';
        }

        $village = $district !== null
            ? WilayahVillage::query()
                ->where('district_code', $district->code)
                ->where('name', (string) $data['village'])
                ->first()
            : null;
        if ($village === null) {
            $errors['village'] = 'Desa/Kelurahan tidak valid untuk kecamatan yang dipilih. Silakan pilih dari daftar.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    public function saveEducation(): void
    {
        $this->guardWritable();

        $validated = $this->validate(ApplicationRules::education(), ApplicationRules::messages(), ApplicationRules::attributes());

        app(ApplicationService::class)->saveEducation($this->application, $validated);

        $this->refreshApplication();
        $this->step = 3;
        $this->dispatch('saved');
    }

    public function saveFamily(): void
    {
        $this->guardWritable();

        $validated = $this->validate(ApplicationRules::family(), ApplicationRules::messages(), ApplicationRules::attributes());

        app(ApplicationService::class)->saveFamily($this->application, $validated);

        $this->refreshApplication();
        $this->step = 4;
        $this->dispatch('saved');
    }

    public function saveChoices(): void
    {
        $this->guardWritable();

        $validated = $this->validate(
            ApplicationRules::choices($this->application->admission_period_id),
            ApplicationRules::messages(),
            ApplicationRules::attributes(),
        );

        app(ApplicationService::class)->saveChoices($this->application, $validated);

        $this->refreshApplication();
        $this->step = 5;
        $this->dispatch('saved');
    }

    public function goTo(int $step): void
    {
        $this->step = max(1, min(5, $step));
    }

    private function guardWritable(): void
    {
        if (! $this->application || $this->application->status !== ApplicationStatus::Draft) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'form' => 'Data pendaftaran sudah dikirim dan dibekukan. Hubungi panitia untuk koreksi resmi.',
            ]);
        }
    }

    public function render()
    {
        $currentYear = (int) date('Y');
        $this->tahun_terbaru = $currentYear - 15;
        $this->tahun_awal = $currentYear - 100;

        // Jangan sembunyikan tahun dari data lama yang berada di luar rentang.
        if ($this->birth_year !== '' && ctype_digit($this->birth_year)) {
            $storedYear = (int) $this->birth_year;
            $this->tahun_terbaru = max($this->tahun_terbaru, $storedYear);
            $this->tahun_awal = min($this->tahun_awal, $storedYear);
        }

        $periodId = $this->application?->admission_period_id;

        return view('livewire.camaba.wizard', [
            'paths' => AdmissionPath::active()->orderBy('sort_order')->get(),
            'waves' => $periodId ? AdmissionWave::where('admission_period_id', $periodId)->where('is_active', true)->orderBy('sort_order')->get() : collect(),
            'programs' => StudyProgram::active()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
