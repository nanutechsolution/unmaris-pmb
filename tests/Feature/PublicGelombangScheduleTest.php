<?php

use App\Livewire\Admin\GelombangManager;
use App\Livewire\PendaftaranWizard;
use App\Models\Gelombang;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
|--------------------------------------------------------------------------
| Public PMB schedule - smart academic year filtering
|--------------------------------------------------------------------------
|
| These tests describe the business rules for the public "Jadwal Gelombang"
| section: only the relevant academic year, never finished periods, an
| explicit upcoming/closed state, and no registration button unless the
| period is really open.
|
*/

if (! function_exists('pmbScheduleGelombang')) {
    function pmbScheduleGelombang(
        string $nama,
        ?string $tahun,
        string $mulai,
        string $selesai,
        bool $active = false
    ): Gelombang {
        return Gelombang::create([
            'nama_gelombang' => $nama,
            'tahun_akademik' => $tahun,
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $selesai,
            'is_active' => $active,
        ]);
    }
}

beforeEach(function () {
    $this->withoutVite();
});

test('only the current academic year is shown on the public page', function () {
    $old = pmbScheduleGelombang('Gelombang Lama', '2026/2027', now()->subDays(60)->toDateString(), now()->subDays(30)->toDateString(), true);
    $current = pmbScheduleGelombang('Gelombang Baru', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);

    $this->get('/')
        ->assertOk()
        ->assertSee($current->nama_gelombang)
        ->assertDontSee($old->nama_gelombang);
});

test('an unlabeled running period is not hidden by a future academic year', function () {
    $legacy = pmbScheduleGelombang('Gelombang Tanpa TA', null, now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    pmbScheduleGelombang('Gelombang TA Baru', '2028/2029', now()->addDays(30)->toDateString(), now()->addDays(60)->toDateString(), true);

    $this->get('/')
        ->assertOk()
        ->assertSee($legacy->nama_gelombang)
        ->assertSee('Sedang Dibuka');
});

test('finished periods are not shown as an active schedule', function () {
    $finished = pmbScheduleGelombang('Gelombang Selesai', '2026/2027', now()->subDays(60)->toDateString(), now()->subDay()->toDateString(), true);

    $this->get('/')
        ->assertOk()
        ->assertSee('Belum ada jadwal gelombang')
        ->assertDontSee($finished->nama_gelombang);
});

test('upcoming periods are shown with the Akan Datang badge', function () {
    $upcoming = pmbScheduleGelombang('Gelombang Mendatang', '2028/2029', now()->addDays(7)->toDateString(), now()->addDays(30)->toDateString());

    $this->get('/')
        ->assertOk()
        ->assertSee($upcoming->nama_gelombang)
        ->assertSee('Akan Datang')
        ->assertDontSee('data-gelombang-cta="'.$upcoming->id.'"', false);
});

test('an open period shows the registration button', function () {
    $open = pmbScheduleGelombang('Gelombang Dibuka', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);

    $this->get('/')
        ->assertOk()
        ->assertSee($open->nama_gelombang)
        ->assertSee('Sedang Dibuka')
        ->assertSee('data-gelombang-cta="'.$open->id.'"', false);
});

test('a manually closed period never shows the registration button', function () {
    $closed = pmbScheduleGelombang('Gelombang Ditutup', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), false);

    $this->get('/')
        ->assertOk()
        ->assertSee($closed->nama_gelombang)
        ->assertSee('Ditutup')
        ->assertDontSee('data-gelombang-cta="'.$closed->id.'"', false);
});

test('the public page shows an empty state when no period is relevant', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Belum ada jadwal gelombang');
});

test('the admin keeps the full schedule history', function () {
    pmbScheduleGelombang('Gelombang Historis', '2025/2026', now()->subYears(1)->toDateString(), now()->subMonths(10)->toDateString());
    pmbScheduleGelombang('Gelombang Berjalan', '2026/2027', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    pmbScheduleGelombang('Gelombang Rencana', '2027/2028', now()->addMonths(3)->toDateString(), now()->addMonths(5)->toDateString());

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(GelombangManager::class)
        ->assertSee('Gelombang Historis')
        ->assertSee('Gelombang Berjalan')
        ->assertSee('Gelombang Rencana');
});

test('admin filters follow the academic year and the derived status', function () {
    pmbScheduleGelombang('Gelombang Lama', '2026/2027', now()->subDays(60)->toDateString(), now()->subDay()->toDateString());
    pmbScheduleGelombang('Gelombang Aktif', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    pmbScheduleGelombang('Gelombang Rencana', '2028/2029', now()->addDays(30)->toDateString(), now()->addDays(60)->toDateString());

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(GelombangManager::class)
        ->set('filterTahunAkademik', '2026/2027')
        ->assertSee('Gelombang Lama')
        ->assertDontSee('Gelombang Aktif')
        ->set('filterTahunAkademik', '')
        ->set('filterStatus', Gelombang::STATUS_DIBUKA)
        ->assertSee('Gelombang Aktif')
        ->assertDontSee('Gelombang Lama')
        ->set('filterStatus', Gelombang::STATUS_AKAN_DATANG)
        ->assertSee('Gelombang Rencana')
        ->assertDontSee('Gelombang Aktif')
        ->set('filterStatus', '')
        ->set('search', 'Rencana')
        ->assertSee('Gelombang Rencana')
        ->assertDontSee('Gelombang Lama');
});

test('the public status follows date changes', function () {
    $gelombang = pmbScheduleGelombang('Gelombang Dinamis', '2027/2028', now()->addDays(5)->toDateString(), now()->addDays(20)->toDateString(), true);

    $this->get('/')->assertSee('Akan Datang');

    $gelombang->update([
        'tgl_mulai' => now()->subDay()->toDateString(),
        'tgl_selesai' => now()->addDays(5)->toDateString(),
    ]);

    $this->get('/')
        ->assertSee('Sedang Dibuka')
        ->assertSee('Daftar Sekarang');

    $gelombang->update([
        'tgl_selesai' => now()->subDay()->toDateString(),
    ]);

    $this->get('/')
        ->assertSee('Belum ada jadwal gelombang')
        ->assertDontSee('Gelombang Dinamis');
});

test('the public schedule follows the configured academic year switch', function () {
    $old = pmbScheduleGelombang('Gelombang TA Lama', '2026/2027', now()->subDays(100)->toDateString(), now()->subDays(60)->toDateString(), true);

    $this->get('/')->assertDontSee($old->nama_gelombang);

    $new = pmbScheduleGelombang('Gelombang TA Baru', '2027/2028', now()->subDay()->toDateString(), now()->addDays(30)->toDateString(), true);

    $this->get('/')
        ->assertSee($new->nama_gelombang)
        ->assertDontSee($old->nama_gelombang);
});

test('the public page does not run an N+1 query on admission periods', function () {
    pmbScheduleGelombang('Gelombang Satu', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    pmbScheduleGelombang('Gelombang Dua', '2027/2028', now()->addDays(1)->toDateString(), now()->addDays(15)->toDateString());
    pmbScheduleGelombang('Gelombang Tiga', '2027/2028', now()->addDays(2)->toDateString(), now()->addDays(20)->toDateString());

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        if (str_contains($query->sql, 'gelombangs')) {
            $queries[] = $query->sql;
        }
    });

    $this->get('/')->assertOk();

    expect(count($queries))->toBeLessThanOrEqual(4);
});

test('the registration wizard locks to the period that is open today', function () {
    $open = pmbScheduleGelombang('Gelombang Open', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    pmbScheduleGelombang('Gelombang Future', '2028/2029', now()->addDays(40)->toDateString(), now()->addDays(70)->toDateString(), true);

    $user = User::factory()->create(['role' => 'camaba']);
    $this->actingAs($user);

    Livewire::test(PendaftaranWizard::class)
        ->assertSet('gelombang_id', $open->id);
});

test('opening next years period does not close the running period', function () {
    $current = pmbScheduleGelombang('Gelombang Berjalan', '2027/2028', now()->subDay()->toDateString(), now()->addDays(10)->toDateString(), true);
    $next = pmbScheduleGelombang('Gelombang Berikutnya', '2028/2029', now()->addDays(40)->toDateString(), now()->addDays(70)->toDateString(), false);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    Livewire::test(GelombangManager::class)
        ->call('toggleActive', $next->id);

    expect($current->fresh()->is_active)->toBeTrue();
    expect($next->fresh()->is_active)->toBeTrue();
    expect($next->fresh()->status())->toBe(Gelombang::STATUS_AKAN_DATANG);
});
