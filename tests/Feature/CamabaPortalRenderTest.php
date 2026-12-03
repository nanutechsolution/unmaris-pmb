<?php

use App\Livewire\Camaba\Helpdesk;
use App\Livewire\Camaba\Pembayaran;
use App\Livewire\PendaftaranWizard;
use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function tempCamabaPendaftar(): array
{
    $user = User::factory()->create(['role' => 'camaba']);

    $pendaftar = Pendaftar::create([
        'user_id' => $user->id,
        'tempat_lahir' => 'Tambolaka',
        'tgl_lahir' => '2005-05-20',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Testing',
        'agama' => 'Katolik',
        'asal_sekolah' => 'SMA Negeri 1',
        'tahun_lulus' => 2024,
        'nama_ayah' => 'Ayah',
        'nama_ibu' => 'Ibu',
        'pilihan_prodi_1' => 'Teknik Informatika',
        'nomor_hp' => '081234567890',
    ]);

    $pendaftar->status_pendaftaran = 'draft';
    $pendaftar->status_pembayaran = 'belum_bayar';
    $pendaftar->save();

    return [$user, $pendaftar];
}

test('camaba portal pages render', function () {
    [$user] = tempCamabaPendaftar();
    $this->actingAs($user);

    $this->get(route('camaba.dashboard'))->assertOk()->assertSee('Halo');
    $this->get(route('camaba.formulir'))->assertOk();
    $this->get(route('camaba.documents'))->assertOk();
    $this->get(route('camaba.pembayaran'))->assertOk();
    $this->get(route('camaba.pengumuman'))->assertOk();
    $this->get(route('camaba.helpdesk'))->assertOk();
});

test('camaba dashboard renders every status branch', function () {
    [$user, $pendaftar] = tempCamabaPendaftar();
    $this->actingAs($user);

    $states = [
        ['status_pendaftaran' => 'draft', 'status_pembayaran' => 'belum_bayar'],
        ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'belum_bayar'],
        ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'menunggu_verifikasi'],
        ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'ditolak'],
        ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'lunas'],
        ['status_pendaftaran' => 'perbaikan', 'status_pembayaran' => 'lunas'],
        ['status_pendaftaran' => 'lulus', 'status_pembayaran' => 'lunas'],
        ['status_pendaftaran' => 'gagal', 'status_pembayaran' => 'lunas'],
    ];

    foreach ($states as $state) {
        $pendaftar->status_pendaftaran = $state['status_pendaftaran'];
        $pendaftar->status_pembayaran = $state['status_pembayaran'];
        $pendaftar->doc_status = ['ktp' => ['status' => 'rejected', 'reason' => 'Foto buram']];
        $pendaftar->save();

        $this->get(route('camaba.dashboard'))->assertOk();
    }
});

test('camaba payment page renders a pending receipt and the replace form', function () {
    [$user, $pendaftar] = tempCamabaPendaftar();

    $pendaftar->status_pendaftaran = 'submit';
    $pendaftar->status_pembayaran = 'menunggu_verifikasi';
    $pendaftar->bukti_pembayaran = 'uploads/pembayaran/contoh.jpg';
    $pendaftar->save();

    $this->actingAs($user);

    $this->get(route('camaba.pembayaran'))->assertOk()->assertSee('Menunggu verifikasi');

    Livewire::test(Pembayaran::class)
        ->set('gantiFile', true)
        ->assertOk()
        ->assertSee('Pilih file bukti transfer');
});

test('camaba announcement page renders each result state', function () {
    [$user, $pendaftar] = tempCamabaPendaftar();
    $this->actingAs($user);

    $pendaftar->status_pendaftaran = 'lulus';
    $pendaftar->prodi_diterima = 'Teknik Informatika';
    $pendaftar->save();
    $user->unsetRelation('pendaftar');
    $this->get(route('camaba.pengumuman'))->assertOk()->assertSee('Selamat, Anda diterima');

    $pendaftar->status_pendaftaran = 'gagal';
    $pendaftar->save();
    $user->unsetRelation('pendaftar');
    $this->get(route('camaba.pengumuman'))->assertOk()->assertSee('belum lulus');

    $pendaftar->status_pendaftaran = 'submit';
    $pendaftar->save();
    $user->unsetRelation('pendaftar');
    $this->get(route('camaba.pengumuman'))->assertOk()->assertSee('sedang diproses');
});

test('camaba helpdesk renders the list and create form', function () {
    [$user] = tempCamabaPendaftar();
    $this->actingAs($user);

    $this->get(route('camaba.helpdesk'))->assertOk();

    Livewire::test(Helpdesk::class)
        ->call('openCreate')
        ->assertOk()
        ->assertSee('Kirim tiket');
});

test('camaba registration wizard renders every step', function () {
    [$user] = tempCamabaPendaftar();
    $this->actingAs($user);

    foreach ([1, 2, 3, 4, 5] as $step) {
        Livewire::test(PendaftaranWizard::class)
            ->set('currentStep', $step)
            ->assertOk();
    }
});

test('camaba documents page shows verification status and locks valid files', function () {
    [$user, $pendaftar] = tempCamabaPendaftar();

    $pendaftar->ktp_path = 'uploads/pendaftar/ktp.pdf';
    $pendaftar->ijazah_path = 'uploads/pendaftar/ijazah.pdf';
    $pendaftar->doc_status = [
        'ktp' => ['status' => 'approved', 'reason' => 'Diunggah dan divalidasi langsung oleh Admin'],
        'ijazah' => ['status' => 'rejected', 'reason' => 'Hasil pindai tidak terbaca'],
    ];
    $pendaftar->save();

    $this->actingAs($user);

    $this->get(route('camaba.documents'))
        ->assertOk()
        ->assertSee('Dokumen pendaftaran')
        ->assertSee('KTP / Kartu Keluarga')
        ->assertSee('Sudah divalidasi dan terkunci.')
        ->assertSee('Hasil pindai tidak terbaca')
        ->assertSee('Perbaiki');
});

test('camaba documents page redirects when registration is missing', function () {
    $user = User::factory()->create(['role' => 'camaba']);
    $this->actingAs($user);

    $this->get(route('camaba.documents'))->assertRedirect(route('camaba.formulir'));
});

test('payment proof is served from the private disk only to owner and staff', function () {
    Storage::fake('local');
    Storage::fake('public');

    [$user, $pendaftar] = tempCamabaPendaftar();

    Storage::disk('local')->put('uploads/pembayaran/bukti.jpg', 'fake-image');
    $pendaftar->bukti_pembayaran = 'uploads/pembayaran/bukti.jpg';
    $pendaftar->save();

    $this->actingAs($user)->get(route('pembayaran.bukti', $pendaftar))->assertOk();

    $otherCamaba = User::factory()->create(['role' => 'camaba']);
    $this->actingAs($otherCamaba)->get(route('pembayaran.bukti', $pendaftar))->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('pembayaran.bukti', $pendaftar))->assertOk();
});

test('camaba payment upload is stored on the private disk', function () {
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();

    [$user, $pendaftar] = tempCamabaPendaftar();
    $pendaftar->status_pendaftaran = 'submit';
    $pendaftar->save();

    $this->actingAs($user);

    Livewire::test(Pembayaran::class)
        ->set('bukti_transfer', UploadedFile::fake()->image('bukti.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $pendaftar->refresh();

    expect($pendaftar->status_pembayaran)->toBe('menunggu_verifikasi')
        ->and($pendaftar->bukti_pembayaran)->not->toBeNull();

    Storage::disk('local')->assertExists($pendaftar->bukti_pembayaran);
    Storage::disk('public')->assertMissing($pendaftar->bukti_pembayaran);
});

test('registration wizard locks documents that are already valid', function () {
    [$user, $pendaftar] = tempCamabaPendaftar();

    $pendaftar->status_pendaftaran = 'perbaikan';
    $pendaftar->foto_path = 'uploads/pendaftar/foto.jpg';
    $pendaftar->doc_status = ['foto' => ['status' => 'approved']];
    $pendaftar->save();

    $this->actingAs($user);

    Livewire::test(PendaftaranWizard::class)
        ->set('currentStep', 4)
        ->assertSet('lockedDocs.foto', true)
        ->assertSee('Sudah valid dan terkunci.');
});
test('camaba announcement page redirects when registration is missing', function () {
    $user = User::factory()->create(['role' => 'camaba']);
    $this->actingAs($user);

    $this->get(route('camaba.pengumuman'))->assertRedirect(route('camaba.formulir'));
});
test('registration wizard uses separate day month year fields for birth date', function () {
    [$user] = tempCamabaPendaftar();

    $this->actingAs($user);

    Livewire::test(PendaftaranWizard::class)
        ->assertSet('tanggal_lahir', '20')
        ->assertSet('bulan_lahir', '5')
        ->assertSet('tahun_lahir', '2005')
        ->set('tanggal_lahir', '17')
        ->set('bulan_lahir', '8')
        ->set('tahun_lahir', '2004')
        ->assertSet('tgl_lahir', '2004-08-17')
        ->set('tanggal_lahir', '31')
        ->set('bulan_lahir', '2')
        ->assertSet('tgl_lahir', null)
        ->assertHasErrors(['tgl_lahir']);
});
test('payment upload form keeps the file input mounted for upload events', function () {
    Storage::fake('local');
    Storage::fake('public');

    [$user, $pendaftar] = tempCamabaPendaftar();
    $pendaftar->status_pendaftaran = 'submit';
    $pendaftar->save();

    $this->actingAs($user);

    Livewire::test(Pembayaran::class)
        ->assertSeeHtml('id="bukti-transfer"')
        ->set('bukti_transfer', UploadedFile::fake()->image('bukti.jpg'))
        ->assertSeeHtml('id="bukti-transfer"')
        ->assertDontSee('Mengunggah file...')
        ->assertSee('Kirim bukti pembayaran');
});