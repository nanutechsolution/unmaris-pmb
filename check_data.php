<?php
require 'vendor/autoload.php';

$gels = \App\Models\Gelombang::orderBy('id')->get(['id','nama_gelombang','tahun_akademik','is_active','tgl_mulai','tgl_selesai']);
echo "Total gelombang: " . count($gels) . "\n";
foreach ($gels as $g) {
    $ta = $g->tahun_akademik ?: "-";
    $active = $g->is_active ? "ya" : "tidak";
    echo "ID {$g->id}: {$g->nama_gelombang} | TA: {$ta} | Active: {$active} | Mulai: {$g->tgl_mulai} | Selesai: {$g->tgl_selesai}\n";
}

$pendaftars = \App\Models\Pendaftar::with(['gelombang' => function($q){ $q->select('id','tahun_akademik','nama_gelombang'); }])->get();
echo "\nTotal pendaftar: " . count($pendaftars) . "\n";
foreach ($pendaftars as $p) {
    $gel = $p->gelombang ? "gelombang ID={$p->gelombang_id}, TA={$p->gelombang->tahun_akademik}" : "NULL gelombang_id";
    $status = $p->status_pendaftaran ?? "-";
    echo "Pendaftar ID={$p->id}: status={$status}, {$gel}\n";
}