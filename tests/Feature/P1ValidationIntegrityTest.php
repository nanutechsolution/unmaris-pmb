<?php

use App\Models\User;
use App\Models\PersonalInfo;
use App\Models\Payment;
use App\Models\Pendaftar;
use App\Models\StatusTracking;
use App\Services\PaymentService;
use App\Services\SelectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;

/*
|--------------------------------------------------------------------------
| P1-3B - Integrity Gap Coverage Tests
|--------------------------------------------------------------------------
|
| These tests cover the integrity scenarios identified during the P1-3B
| audit. They verify that the newly centralized validation and database
| constraints are functioning correctly.
|
*/

// ---------------------------------------------------------------------
// PHASE 1: Database Constraint Tests
// ---------------------------------------------------------------------

test('personal_info_nik_must_be_unique', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    PersonalInfo::create([
        'user_id' => $user1->id,
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);

    // Attempt duplicate NIK - should fail at DB level with unique constraint
    $this->expectException(QueryException::class);
    PersonalInfo::create([
        'user_id' => $user2->id,
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);
});

test('personal_info_nisn_must_be_unique', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    PersonalInfo::create([
        'user_id' => $user1->id,
        'nisn' => '1234567890',
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);

    // Attempt duplicate NISN - should fail at DB level with unique constraint
    $this->expectException(QueryException::class);
    PersonalInfo::create([
        'user_id' => $user2->id,
        'nisn' => '1234567890',
        'nik' => '1234567890123457',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);
});

test('payment_reference_must_be_unique_per_personal_info', function () {
    $user = User::factory()->create();
    $personalInfo = PersonalInfo::create([
        'user_id' => $user->id,
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);

    $payment1 = Payment::create([
        'personal_info_id' => $personalInfo->id,
        'nominal' => 200000.00,
        'reference' => 'REF-2026-001',
        'status_pembayaran' => 'belum_bayar',
    ]);

    // Attempt second payment with same reference - should fail at DB level
    $this->expectException(QueryException::class);
    Payment::create([
        'personal_info_id' => $personalInfo->id,
        'nominal' => 200000.00,
        'reference' => 'REF-2026-001',
        'status_pembayaran' => 'belum_bayar',
    ]);
});

// ---------------------------------------------------------------------
// PHASE 2: Payment Domain Tests
// ---------------------------------------------------------------------

test('payment_create_initial_is_idempotent_for_same_personal_info', function () {
    $user = User::factory()->create();
    $personalInfo = PersonalInfo::create([
        'user_id' => $user->id,
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);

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

    // Status tracking row (mirrors registration flow)
    StatusTracking::create([
        'user_id' => $user->id,
        'status_pendaftaran' => 'draft',
        'status_pembayaran' => 'belum_bayar',
        'is_locked' => false,
        'is_synced' => false,
    ]);

    $service = new PaymentService();
    $result1 = $service->createInitialPayment($pendaftar->id, ['nominal' => 200000.00, 'reference' => 'REF-2026-002']);
    $result2 = $service->createInitialPayment($pendaftar->id, ['nominal' => 200000.00, 'reference' => 'REF-2026-002']);

    expect($result1['success'])->toBeTrue();
    expect($result2['success'])->toBeTrue();
});

// ---------------------------------------------------------------------
// PHASE 3: Selection Tests
// ---------------------------------------------------------------------

test('selection_result_can_be_saved_with_valid_scores', function () {
    $user = User::factory()->create();
    $personalInfo = PersonalInfo::create([
        'user_id' => $user->id,
        'nik' => '1234567890123456',
        'tempat_lahir' => 'Sumba',
        'tgl_lahir' => '2005-01-01',
        'jenis_kelamin' => 'L',
        'alamat' => 'Jl. Test',
    ]);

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

    $service = new SelectionService();
    $result = $service->saveSelectionResult($pendaftar->id, [
        'jadwal_ujian' => '2026-01-15',
        'nilai_ujian' => 85,
        'nilai_wawancara' => 90,
    ]);

    expect($result['success'])->toBeTrue();
});
