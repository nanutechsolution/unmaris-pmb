<?php
require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$p = App\Models\Pendaftar::with(['payment', 'statusTracking'])->first();
$output = "";
$output .= "pendaftar status: " . \$p->status_pembayaran . PHP_EOL;
$pay = \$p->payment;
$output .= "payment status: " . (\$pay ? \$pay->status_pembayaran : 'null') . PHP_EOL;
$st = \$p->statusTracking;
$output .= "status_tracking: " . (\$st ? \$st->status_pembayaran : 'null') . PHP_EOL;
file_put_contents('/tmp/debug_status.txt', $output);
echo "done";