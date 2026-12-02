<?php
require 'vendor/autoload.php';

$gels = App\Models\Gelombang::orderBy("id")->get(["id","nama_gelombang","tahun_akademik","is_active","tgl_mulai","tgl_selesai"])->toArray();
file_put_contents("temp_gels.json", json_encode($gels, JSON_PRETTY_PRINT));

$pendaftars = App\Models\Pendaftar::with(["gelombang" => function($q){ $q->select("id","tahun_akademik","nama_gelombang"); }])->get()->toArray();
file_put_contents("temp_pendaftars.json", json_encode($pendaftars, JSON_PRETTY_PRINT));

echo "Done writing temp files\n";
echo "Gelombang count: " . count($gels) . "\n";
echo "Pendaftar count: " . count($pendaftars) . "\n";