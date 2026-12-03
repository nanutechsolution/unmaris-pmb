<?php

use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

function smokeMakeUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function smokeMakePendaftar(): Pendaftar
{
    $gelombang = Gelombang::create([
        'nama_gelombang' => 'Gelombang Uji',
        'tgl_mulai' => now()->subDay(),
        'tgl_selesai' => now()->addMonth(),
        'is_active' => true,
        'tahun_akademik' => '2026/2027',
    ]);

    $camaba = User::factory()->create(['role' => 'camaba']);

    return Pendaftar::create([
        'user_id' => $camaba->id,
        'gelombang_id' => $gelombang->id,
        'tempat_lahir' => 'Semarang',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Uji No. 1',
        'agama' => 'Islam',
        'asal_sekolah' => 'SMA Uji',
        'tahun_lulus' => 2025,
        'nama_ayah' => 'Ayah Uji',
        'nama_ibu' => 'Ibu Uji',
        'pilihan_prodi_1' => 'Teknik Informatika',
        'jalur_pendaftaran' => 'reguler',
    ]);
}

test('admin pages render for the admin role', function () {
    $admin = smokeMakeUser('admin');
    $pendaftar = smokeMakePendaftar();

    $this->actingAs($admin);

    $routes = [
        'admin.dashboard',
        'admin.pendaftar.index',
        'admin.pendaftar.create',
        'admin.seleksi.index',
        'admin.wawancara.index',
        'admin.gelombang.index',
        'admin.prodi.index',
        'admin.payment-report',
        'admin.referral',
        'admin.referral-manager.index',
        'admin.referral-scheme',
        'admin.beasiswa.index',
        'admin.announcements.index',
        'admin.laporan.index',
        'admin.geographic.index',
        'admin.helpdesk.index',
        'admin.users.index',
        'admin.settings',
        'admin.facilities',
        'admin.academic-year-mapper',
        'admin.logs.index',
    ];

    foreach ($routes as $name) {
        $this->get(route($name))->assertOk();
    }

    $this->get(route('admin.pendaftar.show', $pendaftar->id))->assertOk();
});

test('academic staff pages render', function () {
    $this->actingAs(smokeMakeUser('akademik'));

    foreach ([
        'admin.dashboard',
        'admin.pendaftar.index',
        'admin.pendaftar.create',
        'admin.seleksi.index',
        'admin.wawancara.index',
        'admin.gelombang.index',
        'admin.prodi.index',
        'admin.laporan.index',
        'admin.beasiswa.index',
        'admin.announcements.index',
    ] as $name) {
        $this->get(route($name))->assertOk();
    }
});

test('finance staff pages render', function () {
    $this->actingAs(smokeMakeUser('keuangan'));

    foreach ([
        'admin.dashboard',
        'admin.pendaftar.index',
        'admin.pendaftar.create',
        'admin.payment-report',
        'admin.referral',
        'admin.referral-manager.index',
    ] as $name) {
        $this->get(route($name))->assertOk();
    }
});
