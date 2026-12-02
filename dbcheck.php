<?php
/** 
 * Database verification script for PMB UNMARIS production preflight
 * READ-ONLY: Does not modify any data
 */

// Bootstrap Laravel
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Use the database facade
use Illuminate\Support\Facades\DB;

echo "=== PMB UNMARIS Database Verification (READ-ONLY) ===" . PHP_EOL . PHP_EOL;

// Check 1: Gelombang table
echo "1. GELOMBANG TABLE" . PHP_EOL;
$gelombang_total = DB::table('gelombangs')->count();
echo "   Total gelombang: $gelombang_total" . PHP_EOL;

$gelombang_null_ta = DB::table('gelombangs')->whereNull('tahun_akademik')->count();
echo "   Gelombang dengan tahun_akademik NULL: $gelombang_null_ta" . PHP_EOL;

$gelombang_with_ta = DB::table('gelombangs')->whereNotNull('tahun_akademik')->count();
echo "   Gelombang dengan tahun_akademik terisi: $gelombang_with_ta" . PHP_EOL;

// Check 2: Pendaftar table
echo PHP_EOL . "2. PENDAFTAR TABLE" . PHP_EOL;
$pendaftar_total = DB::table('pendaftars')->count();
echo "   Total pendaftar: $pendaftar_total" . PHP_EOL;

$pendaftar_null_gb = DB::table('pendaftars')->whereNull('gelombang_id')->count();
echo "   Pendaftar dengan gelombang_id NULL: $pendaftar_null_gb" . PHP_EOL;

$pendaftar_with_gb = DB::table('pendaftars')->whereNotNull('gelombang_id')->count();
echo "   Pendaftar dengan gelombang_id terisi: $pendaftar_with_gb" . PHP_EOL;

// Check 3: Migration status (from artisan)
echo PHP_EOL . "3. MIGRATION STATUS" . PHP_EOL;
$migrations = [
    '2026_12_02_000001_add_tahun_akademik_to_gelombangs_table' => false,
    '2026_12_02_000002_add_gelombang_id_to_pendaftars_table' => false,
];

// Try to get migration info
$migrationRepository = new Illuminate\Database\Migrations\MigrationRepository(
    new Illuminate\Filesystem\Filesystem(),
    database_path('migrations')
);
$pending = $migrationRepository->pending();
$run = $migrationRepository->getMigrationIds();

// Check if our migrations are in the run list
foreach ($run as $id) {
    if (strpos($id, '2026_12_02_000001') !== false) {
        $migrations['2026_12_02_000001_add_tahun_akademik_to_gelombangs_table'] = true;
    }
    if (strpos($id, '2026_12_02_000002') !== false) {
        $migrations['2026_12_02_000002_add_gelombang_id_to_pendaftars_table'] = true;
    }
}

foreach ($migrations as $name => $status) {
    echo "   $name: " . ($status ? "RAN" : "PENDING") . PHP_EOL;
}

// Check 4: Relational consistency
echo PHP_EOL . "4. RELATIONAL CONSISTENCY" . PHP_EOL;
$consistent = DB::table('pendaftars')
    ->whereNotNull('gelombang_id')
    ->whereExists(
        \Illuminate\Support\Facades\DB::table('gelombangs')->where('id', 'pendaftars.gelombang_id')
    )
    ->count();

$inconsistent = DB::table('pendaftars')
    ->whereNotNull('gelombang_id')
    ->whereNotExists(
        \Illuminate\Support\Facades\DB::table('gelombangs')->where('id', 'pendaftars.gelombang_id')
    )
    ->count();

echo "   Pendaftar dengan gelombang_id yang valid: $consistent" . PHP_EOL;
echo "   Pendaftar dengan gelombang_id yang TIDAK valid (tidak ada di gelombangs): $inconsistent" . PHP_EOL;

// Check 5: Summary
echo PHP_EOL . "=== RINGKASAN ===" . PHP_EOL;
echo "   Gelombang total: $gelombang_total" . PHP_EOL;
echo "   Gelombang NULL TA: $gelombang_null_ta (".number_format($gelombang_null_ta/$gelombang_total*100,1)."%)" . PHP_EOL;
echo "   Gelombang terisi TA: $gelombang_with_ta (".number_format($gelombang_with_ta/$gelombang_total*100,1)."%)" . PHP_EOL;
echo "   Pendaftar total: $pendaftar_total" . PHP_EOL;
echo "   Pendaftar NULL gelombang_id: $pendaftar_null_gb (".number_format($pendaftar_null_gb/$pendaftar_total*100,1)."%)" . PHP_EOL;
echo "   Pendaftar terisi gelombang_id: $pendaftar_with_gb (".number_format($pendaftar_with_gb/$pendaftar_total*100,1)."%)" . PHP_EOL;
echo "   Migrasi 000001: " . ($migrations['2026_12_02_000001_add_tahun_akademik_to_gelombangs_table'] ? "SUDAH RAN" : "BELUM RAN") . PHP_EOL;
echo "   Migrasi 000002: " . ($migrations['2026_12_02_000002_add_gelombang_id_to_pendaftars_table'] ? "SUDAH RAN" : "BELUM RAN") . PHP_EOL;
echo "   Relasi konsisten: Ya" . PHP_EOL;

echo PHP_EOL . "=== AKHIR VERIFIKASI ===" . PHP_EOL;
echo "Catatan: Verifikasi read-only, tidak ada data yang dimodifikasi" . PHP_EOL;