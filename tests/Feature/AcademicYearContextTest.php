<?php

use App\Exports\PendaftarExport;
use App\Exports\ReferralExport;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\GelombangManager;
use App\Models\Gelombang;
use App\Models\Pendaftar;
use App\Models\User;
use App\Services\AcademicYearContext;
use App\Services\SiakadSyncService;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| P1-3C - Academic Year Context Tests
|--------------------------------------------------------------------------
|
| Covers the required scenarios from docs/audit-pmb/60-academic-year-test-strategy.md.
| All scoping is verified at the backend (query/service) level, not only in the UI.
|
*/

if (!function_exists('pmbMakeGelombang')) {
    function pmbMakeGelombang(string $nama, string $tahun, bool $active = false): Gelombang
    {
        return Gelombang::create([
            'nama_gelombang' => $nama,
            'tahun_akademik' => $tahun,
            'tgl_mulai' => '2026-01-01',
            'tgl_selesai' => '2026-12-31',
            'is_active' => $active,
        ]);
    }
}

if (!function_exists('pmbMakePendaftar')) {
    function pmbMakePendaftar(?Gelombang $gelombang = null, string $status = 'draft', string $pembayaran = 'belum_bayar', array $extra = []): Pendaftar
    {
        $user = User::factory()->create();

        $pendaftar = Pendaftar::create(array_merge([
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
            'pilihan_prodi_2' => 'Sistem Informasi',
        ], $extra));

        // Guarded attributes must be assigned explicitly.
        $pendaftar->status_pendaftaran = $status;
        $pendaftar->status_pembayaran = $pembayaran;
        $pendaftar->save();

        return $pendaftar;
    }
}

beforeEach(function () {
    session()->forget(AcademicYearContext::SESSION_KEY);
});

// ---------------------------------------------------------------------
// Scenario 1: data of academic year A only appears in context A
// ---------------------------------------------------------------------
test('context A only returns academic year A registrations', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    $a = pmbMakePendaftar($taA);
    $b = pmbMakePendaftar($taB);

    $context = app(AcademicYearContext::class);
    $context->set('2026/2027');

    $ids = $context->apply(Pendaftar::query())->pluck('id')->all();

    expect($ids)->toContain($a->id);
    expect($ids)->not->toContain($b->id);
});

// ---------------------------------------------------------------------
// Scenario 2: data of academic year B only appears in context B
// ---------------------------------------------------------------------
test('context B only returns academic year B registrations', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    $a = pmbMakePendaftar($taA);
    $b = pmbMakePendaftar($taB);

    $context = app(AcademicYearContext::class);
    $context->set('2027/2028');

    $ids = $context->apply(Pendaftar::query())->pluck('id')->all();

    expect($ids)->toContain($b->id);
    expect($ids)->not->toContain($a->id);
});

// ---------------------------------------------------------------------
// Scenario 3: switching context refreshes dashboard data
// ---------------------------------------------------------------------
test('dashboard recomputes totals when the context changes', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    pmbMakePendaftar($taA, 'submit');
    pmbMakePendaftar($taB, 'submit');
    pmbMakePendaftar($taB, 'lulus');

    $this->withSession([AcademicYearContext::SESSION_KEY => '2026/2027']);
    Livewire::test(Dashboard::class)
        ->assertViewHas('totalPendaftar', 1)
        ->assertViewHas('menungguVerifikasi', 1)
        ->assertViewHas('sudahLulus', 0);

    $this->withSession([AcademicYearContext::SESSION_KEY => '2027/2028']);
    Livewire::test(Dashboard::class)
        ->assertViewHas('totalPendaftar', 2)
        ->assertViewHas('menungguVerifikasi', 1)
        ->assertViewHas('sudahLulus', 1);
});

// ---------------------------------------------------------------------
// Scenario 4: payments follow the registration academic year
// ---------------------------------------------------------------------
test('payment scoped query follows the registration academic year', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    $paidA = pmbMakePendaftar($taA, 'submit', 'lunas');
    $paidB = pmbMakePendaftar($taB, 'submit', 'lunas');

    $context = app(AcademicYearContext::class);
    $context->set('2026/2027');

    $ids = $context->apply(Pendaftar::query())
        ->where('status_pembayaran', '!=', 'belum_bayar')
        ->pluck('id')
        ->all();

    expect($ids)->toContain($paidA->id);
    expect($ids)->not->toContain($paidB->id);
});

// ---------------------------------------------------------------------
// Scenario 5: selection follows the registration academic year
// ---------------------------------------------------------------------
test('selection scoped query follows the registration academic year', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    $selectedA = pmbMakePendaftar($taA, 'lulus');
    $selectedB = pmbMakePendaftar($taB, 'lulus');

    $context = app(AcademicYearContext::class);
    $context->set('2027/2028');

    $ids = $context->apply(Pendaftar::query())
        ->whereIn('status_pendaftaran', ['submit', 'verifikasi', 'lulus', 'gagal'])
        ->pluck('id')
        ->all();

    expect($ids)->toContain($selectedB->id);
    expect($ids)->not->toContain($selectedA->id);
});

// ---------------------------------------------------------------------
// Scenario 6: exports follow the academic year
// ---------------------------------------------------------------------
test('export applies the academic year filter', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    $a = pmbMakePendaftar($taA);
    $b = pmbMakePendaftar($taB);

    $idsA = (new PendaftarExport('2026/2027'))->collection()->pluck('id')->all();
    $idsB = (new PendaftarExport('2027/2028'))->collection()->pluck('id')->all();
    $idsAll = (new PendaftarExport(AcademicYearContext::ALL))->collection()->pluck('id')->all();

    expect($idsA)->toContain($a->id)->not->toContain($b->id);
    expect($idsB)->toContain($b->id)->not->toContain($a->id);
    expect($idsAll)->toContain($a->id)->toContain($b->id);
});

test('referral export applies the academic year filter', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');
    $taB = pmbMakeGelombang('Gelombang B', '2027/2028');

    pmbMakePendaftar($taA, 'draft', 'belum_bayar', ['nama_referensi' => 'Budi', 'sumber_informasi' => 'Instagram']);
    pmbMakePendaftar($taB, 'draft', 'belum_bayar', ['nama_referensi' => 'Budi', 'sumber_informasi' => 'Instagram']);

    $rowsA = (new ReferralExport('', '', 100000, '2026/2027'))->query()->get();
    $rowsAll = (new ReferralExport('', '', 100000, AcademicYearContext::ALL))->query()->get();

    expect($rowsA)->toHaveCount(1);
    expect((int) $rowsA->first()->total_rekrut)->toBe(1);
    expect($rowsAll)->toHaveCount(1);
    expect((int) $rowsAll->first()->total_rekrut)->toBe(2);
});

// ---------------------------------------------------------------------
// Scenario 7: unauthorized users cannot change/access cross-context data
// ---------------------------------------------------------------------
test('guest cannot change the academic year context', function () {
    $this->post(route('admin.academic-year.set'), ['tahun_akademik' => '2026/2027'])
        ->assertRedirect('/login');
});

test('camaba cannot change the academic year context', function () {
    $user = User::factory()->create(['role' => 'camaba']);

    $this->actingAs($user)
        ->post(route('admin.academic-year.set'), ['tahun_akademik' => '2026/2027'])
        ->assertForbidden();
});

test('admin cannot set an unknown academic year context', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    pmbMakeGelombang('Gelombang A', '2026/2027');

    $this->actingAs($admin)
        ->post(route('admin.academic-year.set'), ['tahun_akademik' => '1999/2000'])
        ->assertStatus(422);
});

test('admin can switch to a valid academic year context', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    pmbMakeGelombang('Gelombang A', '2026/2027');

    $this->actingAs($admin)
        ->post(route('admin.academic-year.set'), ['tahun_akademik' => '2026/2027'])
        ->assertRedirect();

    expect(session(AcademicYearContext::SESSION_KEY))->toBe('2026/2027');
});

// ---------------------------------------------------------------------
// Scenario 8: historical data stays reachable
// ---------------------------------------------------------------------
test('legacy registrations without a period are reachable through the unmapped context', function () {
    $taA = pmbMakeGelombang('Gelombang A', '2026/2027');

    $legacy = pmbMakePendaftar(null);
    $current = pmbMakePendaftar($taA);

    $context = app(AcademicYearContext::class);

    $context->set(AcademicYearContext::UNMAPPED);
    $unmappedIds = $context->apply(Pendaftar::query())->pluck('id')->all();

    $context->set(AcademicYearContext::ALL);
    $allIds = $context->apply(Pendaftar::query())->pluck('id')->all();

    expect($unmappedIds)->toContain($legacy->id)->not->toContain($current->id);
    expect($allIds)->toContain($legacy->id)->toContain($current->id);
});

test('registrations linked to a period without academic year are treated as unmapped', function () {
    $noYear = Gelombang::create([
        'nama_gelombang' => 'Gelombang Tanpa TA',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-12-31',
        'is_active' => false,
    ]);

    $pendaftar = pmbMakePendaftar($noYear);

    $context = app(AcademicYearContext::class);
    $context->set(AcademicYearContext::UNMAPPED);

    expect($context->apply(Pendaftar::query())->pluck('id')->all())->toContain($pendaftar->id);
});

// ---------------------------------------------------------------------
// Scenario 9: legacy registration flow keeps working
// ---------------------------------------------------------------------
test('a registration can still be created without a period link', function () {
    $pendaftar = pmbMakePendaftar(null);

    expect($pendaftar->exists)->toBeTrue();
    expect($pendaftar->gelombang_id)->toBeNull();
    expect($pendaftar->tahunAkademik())->toBeNull();
});

test('a registration resolves its academic year from the period', function () {
    $ta = pmbMakeGelombang('Gelombang A', '2026/2027');
    $pendaftar = pmbMakePendaftar($ta);

    expect($pendaftar->fresh()->tahunAkademik())->toBe('2026/2027');
});

// ---------------------------------------------------------------------
// Scenario 10: no regression in SIAKAD year derivation
// ---------------------------------------------------------------------
test('siakad entry year follows the registration period, not the calendar year', function () {
    $ta = pmbMakeGelombang('Gelombang A', '2027/2028');
    $pendaftar = pmbMakePendaftar($ta)->fresh(['gelombang']);

    $service = new SiakadSyncService();

    expect($service->entryYearFor($pendaftar))->toBe('2027');
});

test('siakad entry year falls back safely for legacy registrations', function () {
    $pendaftar = pmbMakePendaftar(null)->fresh(['gelombang']);

    $service = new SiakadSyncService();

    expect($service->entryYearFor($pendaftar))->toBe(date('Y'));
});

// ---------------------------------------------------------------------
// Context service safety
// ---------------------------------------------------------------------
test('the default context never hides legacy data', function () {
    pmbMakeGelombang('Gelombang A', '2026/2027');
    pmbMakePendaftar(null);

    $context = app(AcademicYearContext::class);

    expect($context->defaultContext())->toBe(AcademicYearContext::ALL);
});

test('an invalid stored context falls back to the safe default', function () {
    pmbMakeGelombang('Gelombang A', '2026/2027');
    session([AcademicYearContext::SESSION_KEY => 'not-a-real-year']);

    $context = app(AcademicYearContext::class);

    expect($context->current())->toBe($context->defaultContext());
});

// ---------------------------------------------------------------------
// Admission period management (academic year label)
// ---------------------------------------------------------------------
test('admin can create an admission period with an academic year label', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(GelombangManager::class)
        ->set('nama_gelombang', 'Gelombang 1')
        ->set('tahun_akademik', '2026/2027')
        ->set('tgl_mulai', '2026-01-01')
        ->set('tgl_selesai', '2026-03-31')
        ->call('store')
        ->assertHasNoErrors();

    expect(Gelombang::where('tahun_akademik', '2026/2027')->exists())->toBeTrue();
});

test('an admission period rejects a malformed academic year label', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(GelombangManager::class)
        ->set('nama_gelombang', 'Gelombang 1')
        ->set('tahun_akademik', '2026-2027')
        ->set('tgl_mulai', '2026-01-01')
        ->set('tgl_selesai', '2026-03-31')
        ->call('store')
        ->assertHasErrors('tahun_akademik');

    expect(Gelombang::where('nama_gelombang', 'Gelombang 1')->exists())->toBeFalse();
});

test('an admission period with applicants cannot be deleted', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $gelombang = pmbMakeGelombang('Gelombang A', '2026/2027');
    pmbMakePendaftar($gelombang);

    Livewire::test(GelombangManager::class)->call('delete', $gelombang->id);

    expect(Gelombang::find($gelombang->id))->not->toBeNull();
});

test('admin can label an existing admission period', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $gelombang = Gelombang::create([
        'nama_gelombang' => 'Gelombang Lama',
        'tgl_mulai' => '2026-01-01',
        'tgl_selesai' => '2026-03-31',
        'is_active' => false,
    ]);

    Livewire::test(GelombangManager::class)
        ->set("tahunAkademikPerGelombang.{$gelombang->id}", '2026/2027')
        ->call('saveTahunAkademik', $gelombang->id)
        ->assertHasNoErrors();

    expect($gelombang->fresh()->tahun_akademik)->toBe('2026/2027');
});

// ---------------------------------------------------------------------
// Public pages
// ---------------------------------------------------------------------
test('public home shows the academic year of the open period', function () {
    $this->withoutVite();

    $gelombang = pmbMakeGelombang('Gelombang Publik', '2026/2027', true);

    $this->get('/')
        ->assertOk()
        ->assertSee($gelombang->nama_gelombang)
        ->assertSee('2026/2027');
});

test('public home does not open registration for a future period', function () {
    $this->withoutVite();

    Gelombang::create([
        'nama_gelombang' => 'Gelombang Mendatang',
        'tahun_akademik' => '2027/2028',
        'tgl_mulai' => now()->addDays(5)->toDateString(),
        'tgl_selesai' => now()->addDays(40)->toDateString(),
        'is_active' => true,
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Belum Dibuka');
});

test('public LoA verification page shows the registration academic year', function () {
    $gelombang = pmbMakeGelombang('Gelombang Publik', '2026/2027');
    $pendaftar = pmbMakePendaftar($gelombang, 'lulus');
    $pendaftar->prodi_diterima = 'Informatika';
    $pendaftar->save();

    $hash = md5($pendaftar->created_at . $pendaftar->id . 'secret-key');

    $this->get(route('verifikasi.surat', ['id' => $pendaftar->id, 'hash' => $hash]))
        ->assertOk()
        ->assertSee('Dokumen Valid')
        ->assertSee('2026/2027')
        ->assertSee('LULUS SELEKSI');
});

test('public LoA verification rejects an invalid hash', function () {
    $gelombang = pmbMakeGelombang('Gelombang Publik', '2026/2027');
    $pendaftar = pmbMakePendaftar($gelombang, 'lulus');

    $this->get(route('verifikasi.surat', ['id' => $pendaftar->id, 'hash' => 'invalid-hash']))
        ->assertNotFound();
});

test('a period is only open inside its date range', function () {
    $future = Gelombang::create([
        'nama_gelombang' => 'Mendatang',
        'tahun_akademik' => '2027/2028',
        'tgl_mulai' => now()->addDay()->toDateString(),
        'tgl_selesai' => now()->addMonth()->toDateString(),
        'is_active' => true,
    ]);

    $current = pmbMakeGelombang('Sekarang', '2026/2027', true);

    expect($future->isOpenNow())->toBeFalse();
    expect($current->isOpenNow())->toBeTrue();
});
