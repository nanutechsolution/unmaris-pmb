<?php

use App\Livewire\Admin\AcademicYearMapper;
use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

function pmbAcademicYearMapperRegistration(User $user, ?Gelombang $gelombang = null): Pendaftar
{
    $pendaftar = Pendaftar::create([
        'user_id' => $user->id,
        'gelombang_id' => $gelombang?->id,
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
        'agama' => 'islam',
        'asal_sekolah' => 'SMA Test',
        'tahun_lulus' => 2025,
        'nama_ayah' => 'Ayah Test',
        'nama_ibu' => 'Ibu Test',
        'pilihan_prodi_1' => 'Informatika',
    ]);

    $pendaftar->status_pendaftaran = 'draft';
    $pendaftar->status_pembayaran = 'belum_bayar';
    $pendaftar->save();

    return $pendaftar;
}

test('admin can map unmapped registrations to an academic year', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000015']);
    $this->actingAs($admin);

    $gelombang = Gelombang::create([
        'nama_gelombang' => 'Gelombang Pemetaan',
        'tahun_akademik' => '2027/2028',
        'tgl_mulai' => '2027-01-01',
        'tgl_selesai' => '2027-12-31',
        'is_active' => false,
    ]);

    $camaba = User::factory()->create([
        'role' => 'camaba',
        'name' => 'Pemetaan Lama',
        'nomor_hp' => '081200000016',
    ]);

    $pendaftar = pmbAcademicYearMapperRegistration($camaba);

    Livewire::test(AcademicYearMapper::class)
        ->set('targetGelombangId', $gelombang->id)
        ->set('selected', [(string) $pendaftar->id])
        ->call('mapSelected')
        ->assertHasNoErrors();

    expect($pendaftar->fresh()->gelombang_id)->toBe($gelombang->id);
});

test('admin cannot map registrations to a gelombang without an academic year', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000017']);
    $this->actingAs($admin);

    $gelombangTanpaTahun = Gelombang::create([
        'nama_gelombang' => 'Gelombang Belum Berlabel',
        'tahun_akademik' => null,
        'tgl_mulai' => '2027-01-01',
        'tgl_selesai' => '2027-12-31',
        'is_active' => false,
    ]);

    $camaba = User::factory()->create([
        'role' => 'camaba',
        'name' => 'Pemetaan Lama 2',
        'nomor_hp' => '081200000018',
    ]);

    $pendaftar = pmbAcademicYearMapperRegistration($camaba);

    Livewire::test(AcademicYearMapper::class)
        ->set('targetGelombangId', $gelombangTanpaTahun->id)
        ->set('selected', [(string) $pendaftar->id])
        ->call('mapSelected')
        ->assertHasErrors('targetGelombangId');

    expect($pendaftar->fresh()->gelombang_id)->toBeNull();
});

test('admin can map all unmapped registrations from the current search', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000019']);
    $this->actingAs($admin);

    $gelombang = Gelombang::create([
        'nama_gelombang' => 'Gelombang Pemetaan 2',
        'tahun_akademik' => '2026/2027',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-12-31',
        'is_active' => false,
    ]);

    $luna = User::factory()->create(['role' => 'camaba', 'name' => 'Pemetaan Lunas', 'nomor_hp' => '081200000020']);
    $lain = User::factory()->create(['role' => 'camaba', 'name' => 'Pemetaan Lain', 'nomor_hp' => '081200000021']);

    $pendaftarLunas = pmbAcademicYearMapperRegistration($luna);
    $pendaftarLain = pmbAcademicYearMapperRegistration($lain);

    Livewire::test(AcademicYearMapper::class)
        ->set('targetGelombangId', $gelombang->id)
        ->set('search', 'Pemetaan Lunas')
        ->set('selectAll', true)
        ->call('mapAll')
        ->assertHasNoErrors();

    expect($pendaftarLunas->fresh()->gelombang_id)->toBe($gelombang->id)
        ->and($pendaftarLain->fresh()->gelombang_id)->toBeNull();
});

test('admin academic year mapper page is accessible only to admin', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000022']);
    $this->actingAs($admin);

    $this->get(route('admin.academic-year-mapper'))
        ->assertOk();

    $keuangan = User::factory()->create(['role' => 'keuangan', 'nomor_hp' => '081200000023']);
    $this->actingAs($keuangan);

    $this->get(route('admin.academic-year-mapper'))->assertForbidden();
});
