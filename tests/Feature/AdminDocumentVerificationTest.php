<?php

use App\Livewire\Admin\PendaftarDetail;
use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

function buatPendaftarUntukVerifikasi(string $statusPendaftaran, array $docPaths = []): Pendaftar
{
    $user = User::factory()->create();

    $pendaftar = Pendaftar::create([
        'user_id' => $user->id,
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
        'agama' => 'islam',
        'is_locked' => false,
        'is_synced' => false,
    ]);

    $pendaftar->status_pendaftaran = $statusPendaftaran;
    $pendaftar->status_pembayaran = 'lunas';

    foreach ($docPaths as $docId => $path) {
        $field = match ($docId) {
            'ktp' => 'ktp_path',
            'akta' => 'akta_path',
            'ijazah' => 'ijazah_path',
            'transkrip' => 'transkrip_path',
            default => null,
        };

        if ($field) {
            $pendaftar->{$field} = $path;
        }
    }

    $pendaftar->save();

    return $pendaftar;
}

test('admin cannot declare verifikasi when required documents are missing', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    // Status lunas + belum ada dokumen yang diunggah -> checklist tidak valid
    $pendaftar = buatPendaftarUntukVerifikasi('submit');

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('updateStatus', 'verifikasi', []);

    expect($pendaftar->fresh()->status_pendaftaran)->toBe('submit');
});

test('admin cannot declare verifikasi when required documents are not checked valid', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $pendaftar = buatPendaftarUntukVerifikasi('submit', [
        'ktp' => 'uploads/dokumen_pendaftar/ktp.pdf',
        'akta' => 'uploads/dokumen_pendaftar/akta.pdf',
        'ijazah' => 'uploads/dokumen_pendaftar/ijazah.pdf',
        'transkrip' => 'uploads/dokumen_pendaftar/transkrip.pdf',
    ]);

    // Dokumen sudah diunggah, tapi belum ditandai valid -> ditolak
    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('updateStatus', 'verifikasi', []);

    expect($pendaftar->fresh()->status_pendaftaran)->toBe('submit');
});

test('admin can declare verifikasi when all required documents are uploaded and checked', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $pendaftar = buatPendaftarUntukVerifikasi('submit', [
        'ktp' => 'uploads/dokumen_pendaftar/ktp.pdf',
        'akta' => 'uploads/dokumen_pendaftar/akta.pdf',
        'ijazah' => 'uploads/dokumen_pendaftar/ijazah.pdf',
        'transkrip' => 'uploads/dokumen_pendaftar/transkrip.pdf',
    ]);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('updateStatus', 'verifikasi', ['ktp', 'akta', 'ijazah', 'transkrip']);

    expect($pendaftar->fresh()->status_pendaftaran)->toBe('verifikasi');
});
