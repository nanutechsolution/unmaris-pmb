<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Fasilitas unggulan kampus sesuai daftar pada brosur resmi PMB
     * 2027/2028, semuanya berstatus tampil di halaman Beranda publik
     * (admin dapat menyembunyikan satu per satu dari Master PMB).
     *
     * Deskripsi adalah keterangan singkat sesuai fungsi fasilitas.
     * Sebagian besar foto sengaja belum diisi: foto yang tersedia di
     * repositori hanya dipasang ke fasilitas yang isinya cocok
     * (laboratorium komputer dan laboratorium praktik), sisanya
     * diunggah admin lewat panel Fasilitas Kampus.
     *
     * Baris yang sudah ada hanya dilengkapi deskripsi/foto yang masih
     * kosong agar editan admin tetap utuh saat seeding ulang.
     */
    public function run(): void
    {
        $facilities = [
            ['name' => 'Ruang Kuliah', 'description' => 'Ruang pembelajaran tatap muka untuk kegiatan perkuliahan.'],
            ['name' => 'Ruang Perpustakaan', 'description' => 'Sumber referensi dan ruang belajar mahasiswa.'],
            ['name' => 'Lapangan Futsal', 'description' => 'Sarana olahraga futsal mahasiswa.'],
            ['name' => 'Lapangan Voli', 'description' => 'Sarana olahraga voli mahasiswa.'],
            ['name' => 'Aula Kampus', 'description' => 'Ruang pertemuan dan kegiatan kampus.'],
            ['name' => 'Ruang Bimbingan Konseling', 'description' => 'Ruang layanan bimbingan dan konseling mahasiswa.'],
            ['name' => 'Internet Wi-Fi', 'description' => 'Akses internet nirkabel di lingkungan kampus.'],
            ['name' => 'Kantin', 'description' => 'Tempat makan dan minuman bagi sivitas kampus.'],
            ['name' => 'Ruang Live Streaming & Podcast / Videotron', 'description' => 'Ruang produksi siaran langsung, podcast, dan videotron kampus.'],
            ['name' => 'Laboratorium Multimedia', 'description' => 'Laboratorium praktik multimedia dan produksi konten.'],
            ['name' => 'Laboratorium Aplikasi', 'description' => 'Laboratorium praktik aplikasi dan pemrograman.', 'image_path' => 'images/kampus/laboratorium-komputer.webp'],
            ['name' => 'Laboratorium Hardware', 'description' => 'Laboratorium praktik perakitan dan perawatan perangkat keras.'],
            ['name' => 'Laboratorium Jaringan', 'description' => 'Laboratorium praktik jaringan komputer.'],
            ['name' => 'Laboratorium K3', 'description' => 'Laboratorium praktik keselamatan dan kesehatan kerja.'],
            ['name' => 'Laboratorium ARS', 'description' => 'Laboratorium praktik administrasi rumah sakit.'],
            ['name' => 'Laboratorium Teknik Lingkungan', 'description' => 'Laboratorium praktik analisis lingkungan.', 'image_path' => 'images/kampus/laboratorium.webp'],
        ];

        foreach ($facilities as $index => $facility) {
            $existing = Facility::query()->where('name', $facility['name'])->first();

            if ($existing) {
                $fill = [];
                if (blank($existing->description) && ! empty($facility['description'])) {
                    $fill['description'] = $facility['description'];
                }
                if (blank($existing->image_path) && ! empty($facility['image_path'] ?? null)) {
                    $fill['image_path'] = $facility['image_path'];
                }

                if ($fill !== []) {
                    $existing->fill($fill)->save();
                }

                continue;
            }

            Facility::create([
                'name' => $facility['name'],
                'description' => $facility['description'],
                'image_path' => $facility['image_path'] ?? null,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
