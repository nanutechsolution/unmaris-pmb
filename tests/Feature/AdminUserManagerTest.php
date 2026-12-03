<?php

use App\Livewire\Admin\UserManager;
use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Models\User;
use App\Services\AcademicYearContext;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

test('admin can create a staff account with the selected role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->set('activeTab', 'petugas')
        ->call('create')
        ->assertSet('role', 'keuangan')
        ->set('name', 'Petugas Keuangan')
        ->set('email', 'keuangan@example.com')
        ->set('nomor_hp', '081234567890')
        ->set('role', 'keuangan')
        ->set('password', 'password123')
        ->call('store')
        ->assertHasNoErrors()
        ->assertSet('activeTab', 'petugas');

    $created = User::where('email', 'keuangan@example.com')->first();

    expect($created)->not->toBeNull()
        ->and($created->role)->toBe('keuangan')
        ->and($created->email_verified_at)->not->toBeNull();
});

test('editing a staff account keeps its role instead of turning it into camaba', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $petugas = User::factory()->create([
        'role' => 'akademik',
        'nomor_hp' => '081200000002',
    ]);

    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $petugas->id)
        ->assertSet('role', 'akademik')
        ->set('name', 'Nama Petugas Baru')
        ->call('update')
        ->assertHasNoErrors();

    $petugas->refresh();

    expect($petugas->name)->toBe('Nama Petugas Baru')
        ->and($petugas->role)->toBe('akademik');
});

test('admin can promote a camaba to a staff role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $camaba = User::factory()->create(['role' => 'camaba', 'nomor_hp' => '081200000003']);

    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $camaba->id)
        ->set('role', 'keuangan')
        ->call('update')
        ->assertHasNoErrors()
        ->assertSet('activeTab', 'petugas');

    expect($camaba->fresh()->role)->toBe('keuangan');
});

test('non admin staff cannot create or promote accounts to a staff role', function () {
    $akademik = User::factory()->create(['role' => 'akademik', 'nomor_hp' => '081200000004']);
    $keuangan = User::factory()->create(['role' => 'keuangan', 'nomor_hp' => '081200000005']);

    $this->actingAs($akademik);

    Livewire::test(UserManager::class)
        ->set('activeTab', 'petugas')
        ->call('create')
        ->assertSet('role', 'camaba')
        ->set('name', 'Akun Baru')
        ->set('email', 'akunbaru@example.com')
        ->set('nomor_hp', '081234567891')
        ->set('password', 'password123')
        ->call('store')
        ->assertHasNoErrors();

    expect(User::where('email', 'akunbaru@example.com')->first()->role)->toBe('camaba');

    Livewire::test(UserManager::class)
        ->call('edit', $keuangan->id)
        ->set('name', 'Tetap Keuangan')
        ->set('role', 'camaba')
        ->call('update')
        ->assertHasNoErrors();

    expect($keuangan->fresh()->role)->toBe('keuangan');
});

test('admin cannot demote their own account', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000006']);
    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $admin->id)
        ->set('name', 'Admin Diperbarui')
        ->set('role', 'camaba')
        ->call('update')
        ->assertHasNoErrors();

    $admin->refresh();

    expect($admin->name)->toBe('Admin Diperbarui')
        ->and($admin->role)->toBe('admin');
});

function pmbUserManagerRegistration(User $user, ?Gelombang $gelombang = null): Pendaftar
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

test('camaba user list follows the selected academic year', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000007']);

    $taA = Gelombang::create([
        'nama_gelombang' => 'Gelombang A',
        'tahun_akademik' => '2026/2027',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-12-31',
        'is_active' => false,
    ]);

    $taB = Gelombang::create([
        'nama_gelombang' => 'Gelombang B',
        'tahun_akademik' => '2027/2028',
        'tgl_mulai' => '2027-01-01',
        'tgl_selesai' => '2027-12-31',
        'is_active' => false,
    ]);

    $camabaA = User::factory()->create([
        'role' => 'camaba',
        'name' => 'Camaba Tahun A',
        'nomor_hp' => '081200000008',
    ]);
    $camabaB = User::factory()->create([
        'role' => 'camaba',
        'name' => 'Camaba Tahun B',
        'nomor_hp' => '081200000009',
    ]);
    $camabaBaru = User::factory()->create([
        'role' => 'camaba',
        'name' => 'Camaba Belum Isi',
        'nomor_hp' => '081200000010',
    ]);
    User::factory()->create([
        'role' => 'keuangan',
        'name' => 'Petugas Keuangan',
        'nomor_hp' => '081200000011',
    ]);

    pmbUserManagerRegistration($camabaA, $taA);
    pmbUserManagerRegistration($camabaB, $taB);

    $this->actingAs($admin);
    $this->withSession([AcademicYearContext::SESSION_KEY => '2026/2027']);

    $component = Livewire::test(UserManager::class)
        ->assertSee('Camaba Tahun A')
        ->assertSee('Camaba Belum Isi')
        ->assertDontSee('Camaba Tahun B');

    $selected = $component->set('selectAll', true)->get('selectedUsers');

    expect($selected)->toContain((string) $camabaA->id)
        ->not->toContain((string) $camabaB->id);

    $component->set('activeTab', 'petugas')
        ->assertSee('Petugas Keuangan')
        ->assertDontSee('Camaba Tahun A');

    $this->withSession([AcademicYearContext::SESSION_KEY => '2027/2028']);

    Livewire::test(UserManager::class)
        ->assertSee('Camaba Tahun B')
        ->assertDontSee('Camaba Tahun A');
});

test('camaba user list shows all years when the context is all academic years', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000012']);

    $taA = Gelombang::create([
        'nama_gelombang' => 'Gelombang A',
        'tahun_akademik' => '2026/2027',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-12-31',
        'is_active' => false,
    ]);

    $taB = Gelombang::create([
        'nama_gelombang' => 'Gelombang B',
        'tahun_akademik' => '2027/2028',
        'tgl_mulai' => '2027-01-01',
        'tgl_selesai' => '2027-12-31',
        'is_active' => false,
    ]);

    $camabaA = User::factory()->create(['role' => 'camaba', 'name' => 'Camaba A', 'nomor_hp' => '081200000013']);
    $camabaB = User::factory()->create(['role' => 'camaba', 'name' => 'Camaba B', 'nomor_hp' => '081200000014']);

    pmbUserManagerRegistration($camabaA, $taA);
    pmbUserManagerRegistration($camabaB, $taB);

    $this->actingAs($admin);
    $this->withSession([AcademicYearContext::SESSION_KEY => AcademicYearContext::ALL]);

    Livewire::test(UserManager::class)
        ->assertSee('Camaba A')
        ->assertSee('Camaba B');
});