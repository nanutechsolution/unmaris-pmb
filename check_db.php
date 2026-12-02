<?php
require 'vendor/autoload.php';

// Use facade directly
echo "DB Default: " . \Illuminate\Support\Facades\Config::get('database.default') . PHP_EOL;
$mysqlConfig = \Illuminate\Support\Facades\Config::get('database.connections.mysql');
echo "DB Host: " . $mysqlConfig['host'] . PHP_EOL;
echo "DB Database: " . $mysqlConfig['database'] . PHP_EOL;
echo "DB Username: " . $mysqlConfig['username'] . PHP_EOL;

// Try to connect and check tables
try {
    $gelombang_count = \Illuminate\Support\Facades\DB::table('gelombangs')->count();
    echo "Gelombang count: $gelombang_count" . PHP_EOL;
    
    $gelombang_null_ta = \Illuminate\Support\Facades\DB::table('gelombangs')->whereNull('tahun_akademik')->count();
    echo "Gelombang dengan tahun_akademik NULL: $gelombang_null_ta" . PHP_EOL;
    
    $pendaftar_count = \Illuminate\Support\Facades\DB::table('pendaftars')->count();
    echo "Pendaftar count: $pendaftar_count" . PHP_EOL;
    
    $pendaftar_null_gb = \Illuminate\Support\Facades\DB::table('pendaftars')->whereNull('gelombang_id')->count();
    echo "Pendaftar dengan gelombang_id NULL: $pendaftar_null_gb" . PHP_EOL;
    
    // Check migration status
    echo PHP_EOL . "Migration status:" . PHP_EOL;
    // We can't easily call artisan from PHP script, so let's just report what we found
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}