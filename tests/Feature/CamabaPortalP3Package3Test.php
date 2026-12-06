<?php

use App\Livewire\Camaba\Wizard;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use Livewire\Livewire;

/*
 * P3 Paket 3 (F-02) regression coverage. The unsaved-changes guard is a
 * client-side Alpine mechanism; these tests prove the server-side contract
 * it relies on — the dirty baseline always mirrors what is actually saved,
 * a successful save moves the baseline, a failed save does not — plus the
 * presence of the guard wiring in the rendered wizard. Real browser
 * behaviour (sidebar click, Back, reload) is covered by the manual
 * scenarios documented in the Paket 3 report, since the test client does
 * not execute JavaScript.
 */

function pk3WilayahChain(): void
{
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);
}

/** @return array<string, mixed> */
function pk3Profile(int $offset = 0): array
{
    return [
        'nik' => str_pad((string) (1000000000000000 + $offset), 16, '0', STR_PAD_LEFT),
        'nisn' => null,
        'birth_place' => 'Tambolaka',
        'birth_date' => '2005-05-20',
        'gender' => 'L',
        'religion' => 'Katolik',
        'phone' => '081234567890',
        'address' => 'Jl. Karya Kasih No. 5, Tambolaka',
        'village' => 'Tambolaka',
        'district' => 'Kota Tambolaka',
        'regency' => 'Kabupaten Sumba Barat Daya',
        'province' => 'Nusa Tenggara Timur',
        'postal_code' => '87254',
    ];
}

/** @return array<string, mixed> */
function pk3Baseline($response): array
{
    $html = $response->getContent();
    if (! preg_match("/data-baseline='([^']*)'/", $html, $matches)) {
        return [];
    }

    return json_decode(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'), true) ?? [];
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    pk3WilayahChain();
});

// The guard wiring is rendered and the baseline mirrors the saved data.
test('wizard renders the unsaved changes guard with a baseline matching saved data', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, pk3Profile());

    $this->actingAs($camaba);
    $response = $this->get(route('camaba.formulir'))->assertOk()
        ->assertSee('beforeunload')
        ->assertSee('popstate')
        ->assertSee('Perubahan belum disimpan')
        ->assertSee('Tetap di Halaman')
        ->assertSee('Tinggalkan Halaman')
        ->assertSee('data-baseline=');

    $baseline = pk3Baseline($response);

    expect($baseline['nik'] ?? null)->toBe(pk3Profile()['nik'])
        ->and($baseline['birth_day'] ?? null)->toBe('20')
        ->and($baseline['birth_month'] ?? null)->toBe('05')
        ->and($baseline['birth_year'] ?? null)->toBe('2005')
        ->and(array_key_exists('birth_date', $baseline))->toBeFalse()
        ->and($baseline['province'] ?? null)->toBe('Nusa Tenggara Timur');
});

// No changes: the filled form state equals the baseline (not dirty), and
// select defaults that exist only in the form (parent status) are mirrored.
test('untouched wizard state matches the baseline', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);

    $this->actingAs($camaba);
    $response = $this->get(route('camaba.formulir'))->assertOk();
    $baseline = pk3Baseline($response);

    expect($baseline['nik'] ?? null)->toBe('')
        ->and($baseline['school_name'] ?? null)->toBe('')
        ->and($baseline['father_status'] ?? null)->toBe('alive')
        ->and($baseline['mother_status'] ?? null)->toBe('alive');

    Livewire::test(Wizard::class)
        ->assertSet('nik', '')
        ->assertSet('father_status', 'alive')
        ->assertSet('mother_status', 'alive');
});

// A successful save moves the baseline to the saved values (clean again).
test('successful save moves the baseline to the saved values', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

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
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    $baseline = pk3Baseline($this->get(route('camaba.formulir'))->assertOk());

    expect($baseline['nik'] ?? null)->toBe('1234567890123456')
        ->and($baseline['province'] ?? null)->toBe('Nusa Tenggara Timur');
});

// A failed save leaves the baseline untouched and the typed input intact.
test('failed save keeps the baseline and the typed input', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, pk3Profile());
    $this->actingAs($camaba);

    $component = Livewire::test(Wizard::class)
        ->set('step', 2)
        ->set('school_name', 'AB')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('saveEducation')
        ->assertHasErrors('school_name')
        ->assertSet('school_name', 'AB');

    $baseline = pk3Baseline($this->get(route('camaba.formulir'))->assertOk());

    // Saved baseline unchanged → the client-side comparison stays dirty.
    expect($baseline['school_name'] ?? null)->toBe('')
        ->and($component->instance()->school_name)->toBe('AB');
});

// The existing inter-step save path also refreshes the baseline, so leaving
// the wizard afterwards does not raise a false warning.
test('inter step save via goTo refreshes the baseline', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    app(ApplicationService::class)->saveProfile($application, pk3Profile());
    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('step', 2)
        ->set('school_name', 'SMA Negeri 1 Tambolaka')
        ->set('school_type', 'SMA')
        ->set('graduation_year', '2024')
        ->call('goTo', 1)
        ->assertHasNoErrors()
        ->assertSet('step', 1);

    $baseline = pk3Baseline($this->get(route('camaba.formulir'))->assertOk());

    expect($baseline['school_name'] ?? null)->toBe('SMA Negeri 1 Tambolaka');
});
