<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Fasilitas unggulan kampus sesuai daftar pada brosur resmi PMB
     * 2027/2028. Foto belum ditetapkan pada seeder; admin mengunggahnya
     * lewat Master PMB -> Fasilitas Kampus sehingga gambar selalu berasal
     * dari kampus sendiri. Baris yang sudah ada tidak diubah agar editan
     * admin (nama, urutan, foto, status) tetap utuh saat seeding ulang.
     */
    public function run(): void
    {
        $facilities = [
            'Ruang Kuliah',
            'Ruang Perpustakaan',
            'Lapangan Futsal',
            'Lapangan Voli',
            'Aula Kampus',
            'Ruang Bimbingan Konseling',
            'Internet Wi-Fi',
            'Kantin',
            'Ruang Live Streaming & Podcast / Videotron',
            'Laboratorium Multimedia',
            'Laboratorium Aplikasi',
            'Laboratorium Hardware',
            'Laboratorium Jaringan',
            'Laboratorium K3',
            'Laboratorium ARS',
            'Laboratorium Teknik Lingkungan',
        ];

        foreach ($facilities as $index => $name) {
            Facility::firstOrCreate(
                ['name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }
    }
}
