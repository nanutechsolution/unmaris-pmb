<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Satu Sumber Kebenaran untuk Portal Camaba
    |--------------------------------------------------------------------------
    |
    | File ini mencerminkan perilaku kode SAAT INI (tidak mengubah aturan bisnis).
    | Gunakan sebagai referensi di Blade view agar tidak ada angka/status
    | yang ditulis langsung di template.
    |
    */

    // --- Kunci dokumen (sesuai enum di model Document + pendaftars.doc_status) ---
    'document_keys' => [

        // Urutan yang konsisten di seluruh kode
        'foto'    => 'Foto',
        'ktp'     => 'KTP/KK',
        'akta'    => 'Akta Kelahiran',
        'ijazah'  => 'Ijazah / SKL',
        'transkrip' => 'Transkrip Nilai',
        'beasiswa' => 'Dokumen Beasiswa',

    ],

    // --- Status dokumen yang dipakai sistem ---
    // "Belum Upload" = field NULL / kosong (bukan ada di enum, tapi deduced dari data)
    'document_statuses' => [

        'pending' => 'Belum Upload',
        'waiting' => 'Menunggu Verifikasi',
        'verified' => 'Valid',
        'rejected' => 'Ditolak',

    ],

    // --- Ketika dokumen boleh diunggah ulang ---
    // Dipelajari dari PendaftaranWizard::documentRules() dan admin PendaftarDetail
    'allow_reupload' => [

        // Boleh diunggah ulang: belum pernah unggah (pending) atau sudah ditolak
        'pending',
        'rejected',

    ],

    // --- DOKUMEN YANG WAJIB diunggah saat submit formulir ---
    // Diambil dari documentRules() di app/Livewire/PendaftaranWizard.php
    // dan logika di livewire.camaba.partials.inline-upload-logic
    'required_at_submit' => [

        'foto',
        'ktp',
        'ijazah',
        'transkrip',

    ],

    // --- Jalur pendaftaran yang butuh file beasiswa ---
    'beasiswa_requires' => [

        'file_beasiswa',

    ],

];