<?php

use App\Livewire\Camaba\Wizard;
use App\Models\Application;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use App\Services\WilayahService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('wilayah sync imports provinces regencies districts and villages with postal codes', function () {
    Http::fake([
        'https://wilayah.id/api/regencies/*' => Http::response([
            'data' => [
                ['code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya'],
            ],
            'meta' => ['administrative_area_level' => 2, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/districts/*' => Http::response([
            'data' => [
                ['code' => '53.18.09', 'name' => 'Kota Tambolaka'],
            ],
            'meta' => ['administrative_area_level' => 3, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/villages/*' => Http::response([
            'data' => [
                ['code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254'],
            ],
            'meta' => ['administrative_area_level' => 4, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/provinces.json' => Http::response([
            'data' => [
                ['code' => '53', 'name' => 'Nusa Tenggara Timur'],
            ],
            'meta' => ['administrative_area_level' => 1, 'updated_at' => '2026-12-04'],
        ]),
    ]);

    $this->artisan('wilayah:sync')->assertExitCode(0);

    expect(WilayahProvince::count())->toBe(1)
        ->and(WilayahRegency::count())->toBe(1)
        ->and(WilayahDistrict::count())->toBe(1)
        ->and(WilayahVillage::count())->toBe(1)
        ->and(WilayahVillage::first()->postal_code)->toBe('87254');
});

test('wilayah sync is idempotent and does not duplicate rows on repeated runs', function () {
    Http::fake([
        'https://wilayah.id/api/provinces.json' => Http::response([
            'data' => [
                ['code' => '53', 'name' => 'Nusa Tenggara Timur'],
            ],
            'meta' => ['administrative_area_level' => 1, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/regencies/*' => Http::response([
            'data' => [
                ['code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya'],
            ],
            'meta' => ['administrative_area_level' => 2, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/districts/*' => Http::response([
            'data' => [
                ['code' => '53.18.09', 'name' => 'Kota Tambolaka'],
            ],
            'meta' => ['administrative_area_level' => 3, 'updated_at' => '2026-12-04'],
        ]),
        'https://wilayah.id/api/villages/*' => Http::response([
            'data' => [
                ['code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254'],
            ],
            'meta' => ['administrative_area_level' => 4, 'updated_at' => '2026-12-04'],
        ]),
    ]);

    $this->artisan('wilayah:sync')->assertExitCode(0);
    $this->artisan('wilayah:sync')->assertExitCode(0);

    expect(WilayahProvince::count())->toBe(1)
        ->and(WilayahRegency::count())->toBe(1)
        ->and(WilayahDistrict::count())->toBe(1)
        ->and(WilayahVillage::count())->toBe(1);
});

test('wilayah sync falls back to the emsifa source when the primary source fails', function () {
    Http::fake([
        'https://wilayah.id/api/*' => Http::response('', 500),
        'https://www.emsifa.com/api-wilayah-indonesia/v2/*' => Http::response([
            'data' => [
                ['code' => '53', 'name' => 'Nusa Tenggara Timur'],
            ],
            'meta' => ['level' => 1, 'updated_at' => '2026-12-04'],
        ], 200),
    ]);

    $this->artisan('wilayah:sync')->assertExitCode(0);

    expect(WilayahProvince::count())->toBe(1)
        ->and(WilayahProvince::first()->name)->toBe('Nusa Tenggara Timur');
});

test('wilayah sync fails when every source is unavailable', function () {
    Http::fake([
        'https://wilayah.id/api/*' => Http::response('', 500),
        'https://www.emsifa.com/api-wilayah-indonesia/v2/*' => Http::response('', 500),
    ]);

    expect(fn () => app(WilayahService::class)->sync('wilayah'))
        ->toThrow(\RuntimeException::class);
});

test('wilayah service rejects an invalid source', function () {
    expect(fn () => app(WilayahService::class)->source('jakarta'))
        ->toThrow(\RuntimeException::class);
});

test('kodepos sync refreshes village postal codes', function () {
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => '87111']);

    Http::fake([
        'https://wilayah.id/api/villages/*' => Http::response([
            'data' => [
                ['code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254'],
                ['code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => '87111'],
            ],
            'meta' => ['administrative_area_level' => 4, 'updated_at' => '2026-12-04'],
        ]),
    ]);

    $this->artisan('kodepos:sync')->assertExitCode(0);

    expect(WilayahVillage::query()->where('name', 'Batu')->value('postal_code'))->toBe('87111');
});

test('wilayah address dropdowns load from the local master data and cascade', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => '87111']);

    Livewire::test(Wizard::class)
        ->assertSet('provinces', [['code' => '53', 'name' => 'Nusa Tenggara Timur']])
        ->assertSet('regencies', [])
        ->set('province', 'Nusa Tenggara Timur')
        ->assertSet('regencies', [['code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']])
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->assertSet('districts', [['code' => '53.18.09', 'name' => 'Kota Tambolaka']])
        ->set('district', 'Kota Tambolaka')
        ->assertSet('villages', [
            ['code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => '87111'],
            ['code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254'],
        ])
        ->set('village', 'Tambolaka')
        ->assertSet('postal_code', '87254');
});

test('changing the province resets the dependent wilayah dropdowns', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    Livewire::test(Wizard::class)
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->assertSet('postal_code', '87254')
        ->set('province', 'Jawa Barat')
        ->assertSet('regency', '')
            ->assertSet('district', '')
            ->assertSet('village', '')
            ->assertSet('postal_code', '');
});

test('wilayah auto fills the postal code from the selected village', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.2001', 'name' => 'Batu', 'postal_code' => null]);

    Livewire::test(Wizard::class)
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Batu')
        ->assertSet('postal_code', '');
});

test('wilayah address save validates the administrative area chain and postal code', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    Livewire::test(Wizard::class)
        ->set('nik', '1234567890123456')
        ->set('birth_place', 'Tambolaka')
        ->set('birth_day', '20')
        ->set('birth_month', '05')
        ->set('birth_year', '2005')
        ->set('gender', 'L')
        ->set('religion', 'Katolik')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Karya Kasih No. 5, Tambolaka')
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->set('postal_code', '87254')
        ->call('saveProfile')
        ->assertHasNoErrors();

    $application = Application::where('user_id', $camaba->id)->firstOrFail();

    expect($application->profile->village)->toBe('Tambolaka')
        ->and($application->profile->district)->toBe('Kota Tambolaka')
        ->and($application->profile->regency)->toBe('Kabupaten Sumba Barat Daya')
        ->and($application->profile->province)->toBe('Nusa Tenggara Timur')
        ->and($application->profile->postal_code)->toBe('87254');
});

test('wilayah address save rejects an unknown village and an invalid postal code', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    Livewire::test(Wizard::class)
        ->set('nik', '1234567890123456')
        ->set('birth_place', 'Tambolaka')
        ->set('birth_day', '20')
        ->set('birth_month', '05')
        ->set('birth_year', '2005')
        ->set('gender', 'L')
        ->set('religion', 'Katolik')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Karya Kasih No. 5, Tambolaka')
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Desa Tidak Ada')
        ->set('postal_code', '87254')
        ->call('saveProfile')
        ->assertHasErrors('village');

    Livewire::test(Wizard::class)
        ->set('nik', '1234567890123456')
        ->set('birth_place', 'Tambolaka')
        ->set('birth_day', '20')
        ->set('birth_month', '05')
        ->set('birth_year', '2005')
        ->set('gender', 'L')
        ->set('religion', 'Katolik')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Karya Kasih No. 5, Tambolaka')
        ->set('province', 'Nusa Tenggara Timur')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->set('district', 'Kota Tambolaka')
        ->set('village', 'Tambolaka')
        ->set('postal_code', '872543')
        ->call('saveProfile')
        ->assertHasErrors('postal_code');
});

test('legacy applicant address data can still be saved without master data validation', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);

    app(ApplicationService::class)->saveProfile($application, [
        'nik' => '1234567890123456',
        'nisn' => null,
        'birth_place' => 'Tambolaka',
        'birth_date' => '2005-05-20',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081234567890',
        'address' => 'Jl. Karya Kasih No. 5, Tambolaka',
        'village' => 'Tambolaka',
        'district' => 'Kota Tambolaka',
        'regency' => 'Sumba Barat Daya',
        'province' => 'Nusa Tenggara Timur',
        'postal_code' => '87254',
    ]);

    expect($application->fresh()->profile->village)->toBe('Tambolaka')
        ->and($application->fresh()->profile->postal_code)->toBe('87254');
});
