<?php

use App\Models\Pendaftar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Payment Status Mass Assignment Tests
|--------------------------------------------------------------------------
|
| Verifies that payment status fields can be updated through property
| assignment (which bypasses mass assignment guards) on the Pendaftar model.
|
*/

test('pendaftar status_pembayaran can be updated_via_property_assignment', function () {
    $user = User::factory()->create();

    $pendaftar = Pendaftar::create([
        'user_id' => $user->id,
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
        'agama' => 'islam',
        'status_pendaftaran' => 'draft',
        'status_pembayaran' => 'belum_bayar',
        'is_locked' => false,
        'is_synced' => false,
    ]);

    // Property assignment bypasses mass assignment guards
    $pendaftar->status_pembayaran = 'lunas';
    $pendaftar->save();

    $fresh = Pendaftar::find($pendaftar->id);
    expect($fresh->status_pembayaran)->toBe('lunas');
});

test('pendaftar status_pembayaran_cannot_be_mass_assigned_via_update_array', function () {
    $user = User::factory()->create();

    $pendaftar = Pendaftar::create([
        'user_id' => $user->id,
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
        'agama' => 'islam',
        'status_pendaftaran' => 'draft',
        'status_pembayaran' => 'belum_bayar',
        'is_locked' => false,
        'is_synced' => false,
    ]);

    // Array-based update silently discards guarded fields
    $pendaftar->update(['status_pembayaran' => 'lunas']);

    $fresh = Pendaftar::find($pendaftar->id);
    expect($fresh->status_pembayaran)->toBe('belum_bayar');
});
