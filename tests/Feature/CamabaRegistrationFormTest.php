<?php

use App\Livewire\Camaba\Start;
use App\Livewire\Camaba\Wizard;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

/**
 * Seed two complete administrative chains so cascade/reset behaviour can be
 * exercised without relying on external wilayah APIs.
 */
function seedCamabaWilayah(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => null]);

    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.10', 'name' => 'Kota Waitabula']);
    WilayahVillage::create(['district_code' => '53.18.10', 'code' => '53.18.10.1001', 'name' => 'Waitabula', 'postal_code' => '87255']);

    WilayahRegency::create(['province_code' => '53', 'code' => '53.19', 'name' => 'Kabupaten Sumba Timur']);
    WilayahDistrict::create(['regency_code' => '53.19', 'code' => '53.19.01', 'name' => 'Kota Waingapu']);
    WilayahVillage::create(['district_code' => '53.19.01', 'code' => '53.19.01.1001', 'name' => 'Waingapu', 'postal_code' => '87111']);
}

/**
 * Fill every required profile field, allowing individual values to be
 * overridden for validation tests.
 */
function fillWizardProfile($component, array $overrides = [])
{
    $values = array_merge([
        'nik' => '1234567890123456',
        'birth_place' => 'Tambolaka',
        'birth_day' => '20',
        'birth_month' => '05',
        'birth_year' => '2005',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081234567890',
        'address' => 'Jl. Karya Kasih No. 5, Tambolaka',
        'province' => 'Nusa Tenggara Timur',
        'regency' => 'Kabupaten Sumba Barat Daya',
        'district' => 'Kota Tambolaka',
        'village' => 'Tambolaka',
        'postal_code' => '87254',
    ], $overrides);

    foreach ($values as $property => $value) {
        $component->set($property, $value);
    }

    return $component;
}

test('formulir menampilkan urutan wilayah dan empat dropdown yang bisa dicari', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    $component = Livewire::test(Wizard::class);
    $html = $component->html();

    expect(substr_count($html, 'role="combobox"'))->toBe(4)
        ->and($html)->toContain('Wilayah tidak ditemukan.')
        ->and($html)->toContain('x-on:keydown.arrow-down')
        ->and($html)->toContain('x-on:keydown.enter');

    $component->assertSeeInOrder(['Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Desa/Kelurahan', 'Kode Pos']);
});

test('provinsi memuat kabupaten lalu kecamatan lalu desa secara otomatis', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    Livewire::test(Wizard::class)
        ->assertSet('regencies', [])
        ->assertSet('districts', [])
        ->assertSet('villages', [])
        ->set('province', 'Nusa Tenggara Timur')
        ->assertSet('regencies', [
            ['code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya'],
            ['code' => '53.19', 'name' => 'Kabupaten Sumba Timur'],
        ])
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->assertSet('districts', [
            ['code' => '53.18.09', 'name' => 'Kota Tambolaka'],
            ['code' => '53.18.10', 'name' => 'Kota Waitabula'],
        ])
        ->set('district', 'Kota Tambolaka')
        ->assertSet('villages', [
            ['code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => null],
            ['code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254'],
        ])
        ->set('village', 'Tambolaka')
        ->assertSet('postal_code', '87254');
});

test('mengubah kabupaten mereset kecamatan desa dan kode pos beserta pilihannya', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    Livewire::test(Wizard::class)
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->assertSet('postal_code', '87254')
        ->set('regency', 'Kabupaten Sumba Timur')
        ->assertSet('district', '')
        ->assertSet('village', '')
        ->assertSet('postal_code', '')
        ->assertSet('districts', [['code' => '53.19.01', 'name' => 'Kota Waingapu']])
        ->assertSet('villages', []);
});

test('mengubah kecamatan mereset desa dan kode pos', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    Livewire::test(Wizard::class)
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->assertSet('postal_code', '87254')
        ->set('district', 'Kota Waitabula')
        ->assertSet('village', '')
        ->assertSet('postal_code', '')
        ->assertSet('villages', [
            ['code' => '53.18.10.1001', 'name' => 'Waitabula', 'postal_code' => '87255'],
        ]);
});

test('kode pos bisa diubah manual dan tetap tersimpan saat simpan profil', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class), [
        'postal_code' => '12345',
    ])
        ->assertSet('postal_code', '12345')
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    $profile = ApplicantProfile::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($profile->postal_code)->toBe('12345');
});

test('validasi server menolak kabupaten yang bukan milik provinsi terpilih', function () {
    $this->actingAs(makeCamaba());

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    WilayahProvince::create(['code' => '32', 'name' => 'Jawa Barat']);
    WilayahRegency::create(['province_code' => '32', 'code' => '32.73', 'name' => 'Kota Bandung']);
    WilayahDistrict::create(['regency_code' => '32.73', 'code' => '32.73.01', 'name' => 'Sukasari']);
    WilayahVillage::create(['district_code' => '32.73.01', 'code' => '32.73.01.1001', 'name' => 'Sarijadi', 'postal_code' => '40151']);

    fillWizardProfile(Livewire::test(Wizard::class), [
        'province' => 'Nusa Tenggara Timur',
        'regency' => 'Kota Bandung',
        'district' => 'Sukasari',
        'village' => 'Sarijadi',
        'postal_code' => '40151',
    ])
        ->call('saveProfile')
        ->assertHasErrors('regency')
        ->assertSee('Kabupaten/Kota tidak valid untuk provinsi yang dipilih.')
        ->assertSet('step', 1);
});

test('validasi server menolak desa yang bukan milik kecamatan terpilih', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class), [
        'district' => 'Kota Tambolaka',
        'village' => 'Waingapu',
    ])
        ->call('saveProfile')
        ->assertHasErrors('village')
        ->assertSee('Desa/Kelurahan tidak valid untuk kecamatan yang dipilih.')
        ->assertSet('step', 1);
});

test('tanggal lahir valid disimpan pada satu kolom birth_date', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class))
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    $profile = ApplicantProfile::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($profile->birth_date->format('Y-m-d'))->toBe('2005-05-20');
});

test('tanggal 29 februari hanya diterima pada tahun kabisat', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class), [
        'birth_day' => '29',
        'birth_month' => '02',
        'birth_year' => '2004',
    ])
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    expect(ApplicantProfile::query()->where('user_id', $camaba->id)->firstOrFail()->birth_date->format('Y-m-d'))
        ->toBe('2004-02-29');
});

test('tanggal tidak valid seperti 31 februari dan 29 februari 2005 ditolak', function (string $day, string $month, string $year) {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class), [
        'birth_day' => $day,
        'birth_month' => $month,
        'birth_year' => $year,
    ])
        ->call('saveProfile')
        ->assertHasErrors('birth_date')
        ->assertSee('Tanggal yang Anda pilih tidak valid. Silakan periksa kembali.')
        ->assertSet('step', 1);
})->with([
    ['31', '02', '2005'],
    ['30', '02', '2005'],
    ['29', '02', '2005'],
]);

test('tanggal lahir yang belum lengkap dan belum dipilih ditolak dengan pesan ramah', function () {
    $this->actingAs(makeCamaba());
    seedCamabaWilayah();

    fillWizardProfile(Livewire::test(Wizard::class), [
        'birth_month' => '',
    ])
        ->call('saveProfile')
        ->assertHasErrors('birth_date')
        ->assertSee('Tanggal lahir belum lengkap. Silakan pilih tanggal, bulan, dan tahun.')
        ->assertSet('step', 1);

    Livewire::test(Wizard::class)
        ->set('birth_day', '')
        ->set('birth_month', '')
        ->set('birth_year', '')
        ->call('saveProfile')
        ->assertHasErrors('birth_date')
        ->assertSee('Silakan pilih tanggal lahir Anda.')
        ->assertSet('step', 1);
});

test('data tanggal lahir lama otomatis mengisi tiga dropdown saat edit', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);

    ApplicantProfile::query()->where('user_id', $camaba->id)->update([
        'birth_date' => '2005-08-15',
    ]);

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('birth_day', '15')
        ->assertSet('birth_month', '08')
        ->assertSet('birth_year', '2005')
        ->assertSet('birth_date', '2005-08-15');
});

test('data alamat lama memuat pilihan turunan saat formulir dibuka kembali', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);

    seedCamabaWilayah();

    ApplicantProfile::query()->where('user_id', $camaba->id)->update([
        'province' => 'Nusa Tenggara Timur',
        'regency' => 'Kabupaten Sumba Barat Daya',
        'district' => 'Kota Tambolaka',
        'village' => 'Tambolaka',
        'postal_code' => '87254',
    ]);

    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('province', 'Nusa Tenggara Timur')
        ->assertCount('regencies', 2)
        ->assertCount('districts', 2)
        ->assertCount('villages', 2);
});

test('tanda bintang wajib tampil konsisten pada setiap langkah', function () {
    $this->actingAs(makeCamaba());

    $component = Livewire::test(Wizard::class);

    $component->assertSee('Wajib diisi');
    $component->assertSeeHtml('font-bold text-red-600">*</span>');

    $html = $component->html();
    expect($html)->toContain('NIK <span class="ml-0.5 font-bold text-red-600"')
        ->and($html)->toContain('Tanggal Lahir <span class="ml-0.5 font-bold text-red-600"')
        ->and($html)->toContain('NISN (opsional)</label>')
        ->and($html)->toContain('Kode Pos (opsional)</label>');

    $component->call('goTo', 2);
    $html = $component->html();
    expect($html)->toContain('Nama Sekolah <span class="ml-0.5 font-bold text-red-600"')
        ->and($html)->toContain('Alamat Sekolah (opsional)</label>');

    $component->call('goTo', 3);
    $html = $component->html();
    expect($html)->toMatch('/Nama Ayah(?:<!--\[if BLOCK\]><!\[endif\]-->)?\s*<span class="ml-0\.5 font-bold text-red-600"/')
        ->and($html)->toContain('NIK Ayah (opsional)')
        ->and($html)->toContain('Status Ayah <span class="ml-0.5 font-bold text-red-600"');

    $component->call('goTo', 4);
    $component->assertSee('Ringkasan Pendaftaran');

    // Required marks for path/program choices now live on the stage-2 page.
    $startHtml = Livewire::test(Start::class)->html();
    expect($startHtml)->toContain('Pilihan Program Studi 1')
        ->and($startHtml)->toContain('font-bold text-red-600');
});

test('wizard tetap bisa menyimpan dan lanjut ke ringkasan setelah perubahan formulir', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);
    seedCamabaWilayah();

    // Choices are confirmed at stage 2 (Start), before the wizard.
    $applicationForChoices = app(ApplicationService::class)->startDraftFor($camaba);
    $path = \App\Models\AdmissionPath::active()->firstOrFail();
    $program = \App\Models\StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $secondProgram = \App\Models\StudyProgram::active()->whereKeyNot($program->id)->firstOrFail();
    app(ApplicationService::class)->saveChoices($applicationForChoices, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => null,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => $secondProgram->id,
    ]);

    $component = fillWizardProfile(Livewire::test(Wizard::class))
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->set('school_name', 'SMA Negeri 1 Tambolaka')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('saveEducation')
        ->assertHasNoErrors()
        ->assertSet('step', 3)
        ->set('father_name', 'Bapak Contoh')
        ->set('father_education', 'SMA')
        ->set('father_occupation', 'Petani')
        ->set('mother_name', 'Ibu Contoh')
        ->set('mother_education', 'SMA')
        ->set('mother_occupation', 'Ibu Rumah Tangga')
        ->call('saveFamily')
        ->assertHasNoErrors()
        ->assertSet('step', 4)
        ->assertSee('Ringkasan Pendaftaran');

    $application = Application::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($application->profileComplete())->toBeTrue()
        ->and($application->educationComplete())->toBeTrue()
        ->and($application->familyComplete())->toBeTrue();
});
