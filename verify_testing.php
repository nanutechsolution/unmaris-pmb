<?php
/** 
 * Testing Database Verification Script 
 * READ-ONLY: Verifies pmb_unmaris_testing database 
 * Does NOT modify any data 
 */

// Bootstrap Laravel application
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Use the database facade
use Illuminate\Support\Facades\DB;

echo "=== PMB UNMARIS TESTING DATABASE VERIFICATION ===" . PHP_EOL . PHP_EOL;

// 1. JUMLAH GELOMBANG
echo "1. GELOMBANG TABLE" . PHP_EOL;
$gelombang_total = DB::table('gelombangs')->count();
echo "   Total gelombang: $gelombang_total" . PHP_EOL;

$gelombang_null_ta = DB::table('gelombangs')->whereNull('tahun_akademik')->count();
echo "   Gelombang dengan tahun_akademik NULL: $gelombang_null_ta" . PHP_EOL;

$gelombang_with_ta = DB::table('gelombangs')->whereNotNull('tahun_akademik')->count();
echo "   Gelombang dengan tahun_akademik terisi: $gelombang_with_ta" . PHP_EOL;

$gelombang_active = DB::table('gelombangs')->where('is_active', true)->count();
echo "   Gelombang aktif: $gelombang_active" . PHP_EOL;

$gelombang_inactive = DB::table('gelombangs')->where('is_active', false)->count();
echo "   Gelombang tidak aktif: $gelombang_inactive" . PHP_EOL;

// 2. JUMLAH PENDAFTAR
echo PHP_EOL . "2. PENDAFTAR TABLE" . PHP_EOL;
$pendaftar_total = DB::table('pendaftars')->count();
echo "   Total pendaftar: $pendaftar_total" . PHP_EOL;

$pendaftar_null_gb = DB::table('pendaftars')->whereNull('gelombang_id')->count();
echo "   Pendaftar dengan gelombang_id NULL: $pendaftar_null_gb" . PHP_EOL;

$pendaftar_with_gb = DB::table('pendaftars')->whereNotNull('gelombang_id')->count();
echo "   Pendaftar dengan gelombang_id terisi: $pendaftar_with_gb" . PHP_EOL;

// 3. PENDAFTAR PERINTAHAN (status)
echo PHP_EOL . "3. STATUS PENDAFTAR" . PHP_EOL;
$pendaftar_draft = DB::table('pendaftars')->where('status_pendaftaran', 'draft')->count();
echo "   Draft: $pendaftar_draft" . PHP_EOL;

$pendaftar_submit = DB::table('pendaftars')->where('status_pendaftaran', 'submit')->count();
echo "   Submit: $pendaftar_submit" . PHP_EOL;

$pendaftar_verifikasi = DB::table('pendaftars')->where('status_pendaftaran', 'verifikasi')->count();
echo "   Verifikasi: $pendaftar_verifikasi" . PHP_EOL;

$pendaftar_lulus = DB::table('pendaftars')->where('status_pendaftaran', 'lulus')->count();
echo "   Lulus: $pendaftar_lulus" . PHP_EOL;

$pendaftar_gagal = DB::table('pendaftars')->where('status_pendaftaran', 'gagal')->count();
echo "   Gagal: $pendaftar_gagal" . PHP_EOL;

$pendaftar_perbaikan = DB::table('pendaftars')->where('status_pendaftaran', 'perbaikan')->count();
echo "   Perbaikan: $pendaftar_perbaikan" . PHP_EOL;

// 4. ORPHAN RECORDS (relasi tidak konsisten)
echo PHP_EOL . "4. RELASI ORPHAN" . PHP_EOL;
$orphan_count = DB::table('pendaftars')
    ->whereNotNull('gelombang_id')
    ->whereNotExists(
        DB::table('gelombangs')->where('id', 'pendaftars.gelombang_id')
    )
    ->count();
echo "   Orphan records (gelombang_id tidak ada di tabel gelombangs): $orphan_count" . PHP_EOL;

// 5. VERIFIKASI MIGRASI
echo PHP_EOL . "5. STATUS MIGRASI" . PHP_EOL;

// Check kolom existence
$ta_column = DB::connection()->getSchemaBuilder()->hasColumn('gelombangs', 'tahun_akademik');
echo "   Kolom tahun_akademik di gelombangs: " . ($ta_column ? "ADA" : "TIDAK ADA") . PHP_EOL;

$gb_column = DB::connection()->getSchemaBuilder()->hasColumn('pendaftars', 'gelombang_id');
echo "   Kolom gelombang_id di pendaftars: " . ($gb_column ? "ADA" : "TIDAK ADA") . PHP_EOL;

// Check FK constraint
try {
    $fk_info = DB::select("
        SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME IN ('pendaftars', 'gelombangs')
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    echo "   FK constraints ditemukan: " . count($fk_info) . " pasangan" . PHP_EOL;
    foreach ($fk_info as $fk) {
        echo "   - $fk->CONSTRAINT_NAME pada $fk->TABLE_NAME ($fk->COLUMN_NAME) -> $fk->REFERENCED_TABLE_NAME" . PHP_EOL;
    }
} catch (Exception $e) {
    echo "   Error cek FK: " . $e->getMessage() . PHP_EOL;
}

// 6. CEK nullOnDelete (via information schema)
echo PHP_EOL . "6. DETAIL FK nullOnDelete" . PHP_EOL;
try {
    $fk_detail = DB::select("
        SELECT COLUMN_NAME, REFERENCED_TABLE_NAME, 
               REFERENCED_COLUMN_NAME, CONSTRAINT_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = 'pendaftars'
        AND COLUMN_NAME = 'gelombang_id'
    ");
    if (!empty($fk_detail)) {
        $fk = $fk_detail[0];
        echo "   Konstanta: $fk->CONSTRAINT_NAME" . PHP_EOL;
        echo   "   Kolom: $fk->COLUMN_NAME" . PHP_EOL;
        echo   "   Direferensikan ke: $fk->REFERENCED_TABLE_NAME.$fk->REFERENCED_COLUMN_NAME" . PHP_EOL;
        // Cek apakah ada ON DELETE clause
        $create_sql = DB::select("SHOW CREATE TABLE pendaftars");
        $create = $create_sql[0]['Create Table'];
        if (strpos($create, 'FOREIGN KEY') !== false) {
            echo "   FOREIGN KEY terdapat di tabel" . PHP_EOL;
            // Extract the FOREIGN KEY definition
            preg_match('/FOREIGN KEY.*?REFERENCES.*?ON DELETE ([A-Za-z]+)/i', $create, $matches);
            if (!empty($matches)) {
                echo "   ON DELETE: $matches[1]" . PHP_EOL;
            }
        }
    } else {
        echo "   Tidak dapat mengambil detail FK" . PHP_EOL;
    }
} catch (Exception $e) {
    echo "   Error: " . $e->getMessage() . PHP_EOL;
}

// 7. RINGKASAN AKHIR
echo PHP_EOL . "=== RINGKASAN AKHIR ===" . PHP_EOL;
echo "   Total gelombang: $gelombang_total" . PHP_EOL;
echo "   Gelombaang NULL TA: $gelombang_null_ta (".number_format($gelombang_null_ta/$gelombang_total*100,1)."%)" . PHP_EOL;
echo "   Gelombang terisi TA: $gelombang_with_ta (".number_format($gelombang_with_ta/$gelombang_total*100,1)."%)" . PHP_EOL;
echo "   Total pendaftar: $pendaftar_total" . PHP_EOL;
echo "   Pendaftar NULL gelombang_id: $pendaftar_null_gb (".number_format($pendaftar_null_gb/$pendaftar_total*100,1)."%)" . PHP_EOL;
echo "   Pendaftar terisi gelombang_id: $pendaftar_with_gb (".number_format($pendaftar_with_gb/$pendaftar_total*100,1)."%)" . PHP_EOL;
echo "   Orphan records: $orphan_count" . PHP_EOL;
echo "   Migrasi tahun_akademik kolom: " . ($ta_column ? "SUDAH ADA" : "BELUM ADA") . PHP_EOL;
echo "   Migrasi gelombang_id kolom: " . ($gb_column ? "SUDAH ADA" : "BELUM ADA") . PHP_EOL;

echo PHP_EOL . "=== AKHIR VERIFIKASI ===" . PHP_EOL;
echo "Catatan: Verifikasi read-only pada database testing (pmb_unmaris_testing)" . PHP_EOL;
echo "Catatan: Data tidak dimodifikasi selama proses verifikasi" . PHP_EOL;