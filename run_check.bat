@echo off
cd C:\UNMARIS\unmaris-pmb
php -r "
require 'vendor/autoload.php';
echo 'Gelombang count: ' . \App\Models\Gelombang::count() . PHP_EOL;
echo 'Pendaftar count: ' . \App\Models\Pendaftar::count() . PHP_EOL;
"