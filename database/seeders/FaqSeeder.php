<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['question' => 'Bagaimana cara mendaftar sebagai calon mahasiswa?', 'answer' => 'Buat akun dengan email aktif, verifikasi email, lalu lengkapi formulir, unggah dokumen, dan ajukan pendaftaran melalui portal camaba.', 'sort_order' => 1],
            ['question' => 'Dokumen apa saja yang wajib diunggah?', 'answer' => 'Dokumen wajib meliputi pas foto, KTP, kartu keluarga, ijazah/surat keterangan lulus, dan transkrip nilai. Daftar lengkap tersedia pada halaman Persyaratan.', 'sort_order' => 2],
            ['question' => 'Bagaimana cara melakukan pembayaran?', 'answer' => 'Setelah pendaftaran diajukan, sistem membuat tagihan. Transfer sesuai nominal ke salah satu rekening resmi, lalu unggah bukti transfer pada menu Pembayaran.', 'sort_order' => 3],
            ['question' => 'Berapa lama verifikasi pembayaran dan dokumen?', 'answer' => 'Verifikasi dilakukan oleh panitia pada hari kerja. Pantau status terbaru pada dashboard portal camaba.', 'sort_order' => 4],
            ['question' => 'Kapan hasil seleksi diumumkan?', 'answer' => 'Hasil seleksi hanya tampil setelah panitia mengumumkan keputusan. Tanggal pengumuman mengikuti jadwal penerimaan yang berlaku.', 'sort_order' => 5],
            ['question' => 'Apakah data dan dokumen saya aman?', 'answer' => 'Dokumen disimpan secara privat dan hanya dapat diakses oleh pemilik akun serta panitia yang berwenang.', 'sort_order' => 6],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question']],
                $faq + ['category' => 'umum', 'is_active' => true],
            );
        }
    }
}
