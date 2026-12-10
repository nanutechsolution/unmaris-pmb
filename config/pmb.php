<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Bootstrap administrator
    |--------------------------------------------------------------------------
    | Akun administrator pertama TIDAK pernah ditulis di source code. Isi
    | variabel berikut pada .env lokal, lalu jalankan `php artisan db:seed`.
    */
    'admin' => [
        'name' => env('PMB_ADMIN_NAME', 'Administrator PMB'),
        'email' => env('PMB_ADMIN_EMAIL'),
        'password' => env('PMB_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Data operasional awal
    |--------------------------------------------------------------------------
    | Nilai di bawah adalah konfigurasi awal yang dapat diubah admin dari
    | panel. Sesuaikan jadwal dengan keputusan panitia PMB sebelum dipakai.
    */
    'seed_period' => filter_var(env('PMB_SEED_PERIOD', false), FILTER_VALIDATE_BOOL),

    'period' => [
        'academic_year' => env('PMB_ACADEMIC_YEAR', '2027/2028'),
        'academic_year_start' => env('PMB_ACADEMIC_YEAR_START', '2027-08-01'),
        'academic_year_end' => env('PMB_ACADEMIC_YEAR_END', '2028-07-31'),
        'name' => env('PMB_PERIOD_NAME', 'Penerimaan Mahasiswa Baru 2027/2028'),
        'registration_start' => env('PMB_REGISTRATION_START', '2026-12-01'),
        // registration_end mengikuti akhir Gelombang 3 pada brosur resmi
        // PMB 2027/2028 (1 Juli – 16 Agustus 2027).
        'registration_end' => env('PMB_REGISTRATION_END', '2027-08-16'),
        'announcement_date' => env('PMB_ANNOUNCEMENT_DATE', '2027-04-15'),
        // Tiga gelombang pendaftaran sesuai brosur resmi PMB 2027/2028.
        'waves' => [
            [
                'name' => env('PMB_WAVE1_NAME', 'Gelombang 1'),
                'registration_start' => env('PMB_WAVE1_START', '2026-12-01'),
                'registration_end' => env('PMB_WAVE1_END', '2027-02-27'),
            ],
            [
                'name' => env('PMB_WAVE2_NAME', 'Gelombang 2'),
                'registration_start' => env('PMB_WAVE2_START', '2027-03-01'),
                'registration_end' => env('PMB_WAVE2_END', '2027-06-30'),
            ],
            [
                'name' => env('PMB_WAVE3_NAME', 'Gelombang 3'),
                'registration_start' => env('PMB_WAVE3_START', '2027-07-01'),
                'registration_end' => env('PMB_WAVE3_END', '2027-08-16'),
            ],
        ],
    ],

    'fee' => [
        'default' => (int) env('PMB_REGISTRATION_FEE', 200000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Master data wilayah Indonesia
    |--------------------------------------------------------------------------
    | Sumber data provinsi/kabupaten/kecamatan/desa dan kode pos. Sumber utama
    | adalah wilayah.id, fallback-nya emsifa. Semua dropdown form memakai data
    | lokal dari tabel master yang diisi melalui `php artisan wilayah:sync` dan
    | `php artisan kodepos:sync`. API tidak pernah dipanggil dari browser.
    */
    'wilayah' => [
        'source' => env('PMB_WILAYAH_SOURCE', 'wilayah'),
        'fallback_source' => env('PMB_WILAYAH_FALLBACK_SOURCE', 'emsifa'),
        'timeout_seconds' => (int) env('PMB_WILAYAH_TIMEOUT_SECONDS', 30),
    ],
];
