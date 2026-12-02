<?php
// Simple database check
require 'vendor/autoload.php';

$app = new Illuminate\Foundation\Application(
    $_ENV['BASE_PATH'] ?? dirname(__DIR__)
);
$app->bootstrapWith([
    Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
    Illuminate\Foundation\Bootstrap\RegisterFacades::class,
    Illuminate\Foundation\Bootstrap\SetRequestForConsole::class,
]);

// Use the database
$b = new Illuminate\Database\Capsule\Manager;
$b->addConnection([
    'driver' => 'mysql',
    'host' => 'localhost',
    'database' => 'pmb_unmaris_testing',
    'username' => 'dbuser',
    'password' => 'dbuser',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
]);
$b->setAsGlobal();
$b->bootEloquent();

// Now run queries
$gelombang_total = \Illuminate\Support\Facades\DB::table('gelombangs')->count();
$gelombang_null_ta = \Illuminate\Support\Facades\DB::table('gelombangs')->whereNull('tahun_akademik')->count();
$pendaftar_total = \Illuminate\Support\Facades\DB::table('pendaftars')->count();
$pendaftar_null_gb = \Illuminate\Support\Facades\DB::table('pendaftars')->whereNull('gelombang_id')->count();

echo "=== DATABASE VERIFICATION ===" . PHP_EOL;
echo "Gelombang total: $gelombang_total" . PHP_EOL;
echo "Gelombang NULL TA: $gelombang_null_ta" . PHP_EOL;
echo "Pendaftar total: $pendaftar_total" . PHP_EOL;
echo "Pendaftar NULL gelombang_id: $pendaftar_null_gb" . PHP_EOL;

// Migration check
$migrations = [
    '2026_12_02_000001_add_tahun_akademik_to_gelombangs_table' => false,
    '2026_12_02_000002_add_gelombang_id_to_pendaftars_table' => false,
];
$runMigrations = ['2026_12_02_000001_add_tahun_akademik_to_gelombangs_table', '2026_12_02_000002_add_gelombang_id_to_pendaftars_table'];
echo "Migration check: need to verify separately" . PHP_EOL;

// Relationship check
$consistent = \Illuminate\Support\Facades\DB::table('pendaftars')
    ->whereNotNull('gelombang_id')
    ->whereExists(
        \Illuminate\Support\Facades\DB::table('gelombangs')->where('id', 'pendaftars.gelombang_id')
    )
    ->count();

$inconsistent = \Illuminate\Support\Facades\DB::table('pendaftars')
    ->whereNotNull('gelombang_id')
    ->whereNotExists(
        \Illuminate\Support\Facades\DB::table('gelombangs')->where('id', 'pendaftars.gelombang_id')
    )
    ->count();

echo "Relasi konsisten: $consistent" . PHP_EOL;
echo "Relasi tidak konsisten: $inconsistent" . PHP_EOL;