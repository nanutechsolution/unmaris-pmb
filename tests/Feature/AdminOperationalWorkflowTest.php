<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\PaymentVerifier;
use App\Livewire\Admin\PendaftarDetail;
use App\Livewire\Admin\PendaftarIndex;
use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Mail::fake();
    Notification::fake();
});

function opsUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function opsPendaftar(array $attributes = []): Pendaftar
{
    $camaba = User::factory()->create(['role' => 'camaba']);

    return Pendaftar::create(array_merge([
        'user_id' => $camaba->id,
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Uji Operasional',
        'agama' => 'islam',
        'pilihan_prodi_1' => 'Teknik Informatika',
        'pilihan_prodi_2' => 'Manajemen',
    ], $attributes));
}

/**
 * Guarded columns (status_pendaftaran, status_pembayaran, is_locked, is_synced,
 * nilai_ujian) are silently dropped by mass assignment, so tests must assign
 * them as properties before saving.
 */
function opsSet(Pendaftar $pendaftar, array $attributes): Pendaftar
{
    foreach ($attributes as $key => $value) {
        $pendaftar->{$key} = $value;
    }

    $pendaftar->save();

    return $pendaftar;
}

/**
 * Livewire actions abort with either an AuthorizationException (Gate) or an
 * HttpException (abort_unless). Livewire's test harness lets those exceptions
 * reach the framework handler, which turns them into a 403 response, so the
 * rejection is asserted on the test response rather than caught as an
 * exception. The callback must return the Livewire test instance.
 */
function opsAssertForbidden(callable $callback): void
{
    $callback()->assertStatus(403);
}

// ---------------------------------------------------------------------------
// Policy / role authorization
// ---------------------------------------------------------------------------

test('pendaftar policy lets all staff roles view but reserves destructive and domain actions', function () {
    $pendaftar = opsPendaftar();

    $admin = opsUser('admin');
    $akademik = opsUser('akademik');
    $keuangan = opsUser('keuangan');
    $camaba = opsUser('camaba');

    expect(Gate::forUser($admin)->allows('view', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($akademik)->allows('view', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($keuangan)->allows('view', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($camaba)->allows('view', $pendaftar))->toBeFalse();

    // The applicant owner may still view their own record.
    expect(Gate::forUser($pendaftar->user)->allows('view', $pendaftar))->toBeTrue();

    // Destructive actions: admin only.
    expect(Gate::forUser($admin)->allows('delete', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($akademik)->allows('delete', $pendaftar))->toBeFalse()
        ->and(Gate::forUser($keuangan)->allows('delete', $pendaftar))->toBeFalse();

    // Payment verification: finance + admin.
    expect(Gate::forUser($keuangan)->allows('verifyPayment', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($akademik)->allows('verifyPayment', $pendaftar))->toBeFalse();

    // Documents / selection / SIAKAD: academic + admin.
    expect(Gate::forUser($akademik)->allows('manageDocuments', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($akademik)->allows('manageSelection', $pendaftar))->toBeTrue()
        ->and(Gate::forUser($keuangan)->allows('manageSelection', $pendaftar))->toBeFalse()
        ->and(Gate::forUser($keuangan)->allows('syncToSiakad', $pendaftar))->toBeFalse();
});

test('academic and finance staff can open any applicant detail page', function () {
    $pendaftar = opsPendaftar();

    $this->actingAs(opsUser('akademik'))
        ->get(route('admin.pendaftar.show', $pendaftar->id))
        ->assertOk();

    $this->actingAs(opsUser('keuangan'))
        ->get(route('admin.pendaftar.show', $pendaftar->id))
        ->assertOk();
});

test('finance staff cannot finalize a selection decision', function () {
    $keuangan = opsUser('keuangan');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'verifikasi',
        'status_pembayaran' => 'lunas',
        'nilai_ujian' => 85,
    ]);

    $this->actingAs($keuangan);

    opsAssertForbidden(function () use ($pendaftar) {
        return Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
            ->call('lulusPilihan', 1);
    });

    $fresh = $pendaftar->fresh();
    expect($fresh->status_pendaftaran)->toBe('verifikasi')
        ->and($fresh->prodi_diterima)->toBeNull();
});

test('academic staff cannot approve or reject payments', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pembayaran' => 'menunggu_verifikasi',
        'bukti_pembayaran' => 'uploads/pembayaran/bukti.jpg',
    ]);

    $this->actingAs($akademik);

    opsAssertForbidden(function () use ($pendaftar) {
        return Livewire::test(PaymentVerifier::class, ['pendaftar' => $pendaftar])->call('approve');
    });

    expect($pendaftar->fresh()->status_pembayaran)->toBe('menunggu_verifikasi');
});

test('non admin staff cannot delete applicants from the index', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();

    $this->actingAs($akademik);

    opsAssertForbidden(function () use ($pendaftar) {
        return Livewire::test(PendaftarIndex::class)->call('deletePendaftar', $pendaftar->id);
    });

    $this->assertDatabaseHas('pendaftars', ['id' => $pendaftar->id]);
});

test('finance staff cannot trigger bulk SIAKAD synchronization', function () {
    $keuangan = opsUser('keuangan');
    $pendaftar = opsPendaftar();

    $this->actingAs($keuangan);

    opsAssertForbidden(function () use ($pendaftar) {
        return Livewire::test(PendaftarIndex::class)
            ->set('selected', [$pendaftar->id])
            ->call('syncToSiakadBulk');
    });
});

// ---------------------------------------------------------------------------
// Payment verification
// ---------------------------------------------------------------------------

test('finance can approve a transfer payment and the change is audited', function () {
    $keuangan = opsUser('keuangan');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pembayaran' => 'menunggu_verifikasi',
        'bukti_pembayaran' => 'uploads/pembayaran/bukti.jpg',
    ]);

    $this->actingAs($keuangan);

    Livewire::test(PaymentVerifier::class, ['pendaftar' => $pendaftar])->call('approve');

    expect($pendaftar->fresh()->status_pembayaran)->toBe('lunas');

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $keuangan->id,
        'action' => 'UPDATE',
        'subject' => 'Keuangan',
    ]);
});

// ---------------------------------------------------------------------------
// Document rejection
// ---------------------------------------------------------------------------

test('rejecting a document requires a reason and records it', function () {
    Storage::fake('public');
    Storage::disk('public')->put('uploads/dokumen_pendaftar/ktp.pdf', 'dummy');

    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'submit',
        'ktp_path' => 'uploads/dokumen_pendaftar/ktp.pdf',
    ]);

    $this->actingAs($akademik);

    // Blank reason: nothing changes.
    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('rejectDocument', 'ktp', '   ');

    expect($pendaftar->fresh()->ktp_path)->toBe('uploads/dokumen_pendaftar/ktp.pdf');

    // Unknown document id: nothing changes.
    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('rejectDocument', 'tidak_ada', 'Alasan');

    expect($pendaftar->fresh()->ktp_path)->toBe('uploads/dokumen_pendaftar/ktp.pdf');

    // Valid rejection: file removed, status set to perbaikan, reason stored.
    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('rejectDocument', 'ktp', 'Foto buram');

    $fresh = $pendaftar->fresh();
    expect($fresh->ktp_path)->toBeNull()
        ->and($fresh->status_pendaftaran)->toBe('perbaikan')
        ->and($fresh->doc_status['ktp']['status'] ?? null)->toBe('rejected')
        ->and($fresh->doc_status['ktp']['reason'] ?? null)->toBe('Foto buram');

    Storage::disk('public')->assertMissing('uploads/dokumen_pendaftar/ktp.pdf');
});

// ---------------------------------------------------------------------------
// Selection rules
// ---------------------------------------------------------------------------

test('status updates reject unknown values', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, ['status_pendaftaran' => 'submit']);

    $this->actingAs($akademik);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('updateStatus', 'status_karangan', []);

    expect($pendaftar->fresh()->status_pendaftaran)->toBe('submit');
});

test('selection cannot be finalized without payment and exam score', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'verifikasi',
        'status_pembayaran' => 'belum_bayar',
        'nilai_ujian' => 0,
    ]);

    $this->actingAs($akademik);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('lulusPilihan', 1);

    expect($pendaftar->fresh()->status_pendaftaran)->toBe('verifikasi');
});

test('eligible applicant can be declared lulus and is locked to the chosen prodi', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'verifikasi',
        'status_pembayaran' => 'lunas',
        'nilai_ujian' => 88,
    ]);

    $this->actingAs($akademik);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('lulusPilihan', 1);

    $fresh = $pendaftar->fresh();
    expect($fresh->status_pendaftaran)->toBe('lulus')
        ->and($fresh->prodi_diterima)->toBe('Teknik Informatika')
        ->and((bool) $fresh->is_locked)->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $akademik->id,
        'action' => 'UPDATE',
        'subject' => 'Keputusan Lulus',
    ]);
});

test('only admin can unlock a finalized decision', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'lulus',
        'status_pembayaran' => 'lunas',
        'nilai_ujian' => 88,
        'prodi_diterima' => 'Teknik Informatika',
        'is_locked' => true,
    ]);

    $this->actingAs($akademik);

    opsAssertForbidden(function () use ($pendaftar) {
        return Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])->call('unlockData');
    });

    expect((bool) $pendaftar->fresh()->is_locked)->toBeTrue();
});

// ---------------------------------------------------------------------------
// Dashboard work queue
// ---------------------------------------------------------------------------

test('dashboard work queue is filtered by role', function () {
    $baru = opsPendaftar();
    opsSet($baru, ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'lunas']);

    $menunggu = opsPendaftar();
    opsSet($menunggu, ['status_pendaftaran' => 'verifikasi', 'status_pembayaran' => 'menunggu_verifikasi']);

    $this->actingAs(opsUser('akademik'));
    $akademikQueue = Livewire::test(Dashboard::class)->viewData('workQueue');
    $akademikLabels = collect($akademikQueue)->pluck('label');

    expect($akademikLabels)->toContain('Pendaftaran baru')
        ->and($akademikLabels)->toContain('Berkas siap divalidasi')
        ->and($akademikLabels)->not->toContain('Pembayaran menunggu verifikasi');

    $baruTask = collect($akademikQueue)->firstWhere('label', 'Pendaftaran baru');
    expect($baruTask['count'])->toBe(1);

    $this->actingAs(opsUser('keuangan'));
    $keuanganQueue = Livewire::test(Dashboard::class)->viewData('workQueue');
    $keuanganLabels = collect($keuanganQueue)->pluck('label');

    expect($keuanganLabels)->toContain('Pembayaran menunggu verifikasi')
        ->and($keuanganLabels)->not->toContain('Pendaftaran baru');

    $bayarTask = collect($keuanganQueue)->firstWhere('label', 'Pembayaran menunggu verifikasi');
    expect($bayarTask['count'])->toBe(1);
});

test('dashboard work queue links point at working filtered lists', function () {
    $this->actingAs(opsUser('admin'));

    $queue = collect(Livewire::test(Dashboard::class)->viewData('workQueue'));

    foreach ($queue as $task) {
        expect($task['href'])->toBeString()->not->toBeEmpty();
    }

    $lulusTask = $queue->firstWhere('label', 'Lulus, belum sinkron SIAKAD');
    expect($lulusTask['href'])->toContain('filterStatus=lulus')
        ->and($lulusTask['href'])->toContain('filterSync=0');
});

// ---------------------------------------------------------------------------
// Index filters
// ---------------------------------------------------------------------------

test('applicant index filters by registration status and payment status', function () {
    $admin = opsUser('admin');

    $match = opsPendaftar();
    opsSet($match, ['status_pendaftaran' => 'submit', 'status_pembayaran' => 'lunas']);

    $other = opsPendaftar();
    opsSet($other, ['status_pendaftaran' => 'verifikasi', 'status_pembayaran' => 'belum_bayar']);

    $this->actingAs($admin);

    $pendaftars = Livewire::test(PendaftarIndex::class)
        ->set('filterStatus', 'submit')
        ->set('filterPembayaran', 'lunas')
        ->viewData('pendaftars');

    expect($pendaftars->total())->toBe(1)
        ->and($pendaftars->first()->id)->toBe($match->id);
});

test('applicant index filters by SIAKAD sync flag', function () {
    $admin = opsUser('admin');

    $synced = opsPendaftar();
    opsSet($synced, ['status_pendaftaran' => 'lulus', 'is_synced' => true]);

    $unsynced = opsPendaftar();
    opsSet($unsynced, ['status_pendaftaran' => 'lulus', 'is_synced' => false]);

    $this->actingAs($admin);

    $pendaftars = Livewire::test(PendaftarIndex::class)
        ->set('filterStatus', 'lulus')
        ->set('filterSync', '0')
        ->viewData('pendaftars');

    expect($pendaftars->total())->toBe(1)
        ->and($pendaftars->first()->id)->toBe($unsynced->id);
});

// ---------------------------------------------------------------------------
// SIAKAD synchronization
// ---------------------------------------------------------------------------

test('siakad sync is blocked before the applicant is declared lulus', function () {
    Http::fake();

    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, ['status_pendaftaran' => 'verifikasi']);

    $this->actingAs($akademik);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('syncToSiakad');

    expect((bool) $pendaftar->fresh()->is_synced)->toBeFalse();
    Http::assertNothingSent();
});

test('siakad sync marks a lulus applicant as synced on a successful response', function () {
    config(['services.siakad.url' => 'https://siakad.test/api/pmb']);
    config(['services.siakad.token' => 'test-token']);

    Http::fake([
        'https://siakad.test/*' => Http::response(['status' => 'ok'], 200),
    ]);

    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'lulus',
        'status_pembayaran' => 'lunas',
        'nilai_ujian' => 90,
        'prodi_diterima' => 'Teknik Informatika',
        'is_locked' => true,
        'is_synced' => false,
    ]);

    $this->actingAs($akademik);

    Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])
        ->call('syncToSiakad');

    expect((bool) $pendaftar->fresh()->is_synced)->toBeTrue();
    Http::assertSent(fn ($request) => $request->url() === 'https://siakad.test/api/pmb');
});

// ---------------------------------------------------------------------------
// Next-action panel
// ---------------------------------------------------------------------------

test('detail page computes role aware next actions from real status', function () {
    $akademik = opsUser('akademik');
    $pendaftar = opsPendaftar();
    opsSet($pendaftar, [
        'status_pendaftaran' => 'verifikasi',
        'status_pembayaran' => 'lunas',
        'nilai_ujian' => 0,
    ]);

    $this->actingAs($akademik);

    $actions = collect(
        Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])->viewData('nextActions')
    );

    expect($actions->pluck('label'))->toContain('Input nilai ujian');

    // Finance should not be told to input exam scores.
    $this->actingAs(opsUser('keuangan'));

    $financeActions = collect(
        Livewire::test(PendaftarDetail::class, ['id' => $pendaftar->id])->viewData('nextActions')
    );

    expect($financeActions->pluck('label'))->not->toContain('Input nilai ujian');
});
