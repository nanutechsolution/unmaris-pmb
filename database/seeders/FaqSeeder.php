<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /**
     * FAQ publik. Isi mengikuti brosur resmi PMB 2027/2028 (persyaratan,
     * biaya pendidikan, beasiswa, gelombang, fasilitas, dan kegiatan
     * mahasiswa) dan alur portal camaba yang berlaku.
     */
    public function run(): void
    {
        $faqs = [
            ['question' => 'Bagaimana cara mendaftar sebagai calon mahasiswa?', 'answer' => 'Buat akun dengan email aktif, verifikasi email, lalu lengkapi formulir, unggah dokumen, dan ajukan pendaftaran melalui portal camaba.', 'sort_order' => 1],
            ['question' => 'Dokumen apa saja yang wajib diunggah?', 'answer' => 'Dokumen wajib meliputi pas foto terbaru ukuran 4x6 latar belakang biru, KTP, Kartu Keluarga, ijazah terakhir SMA/SMK/MA atau Surat Keterangan Lulus, Ijazah SMP, dan Akta Kelahiran. Daftar lengkap tersedia pada halaman Persyaratan.', 'sort_order' => 2],
            ['question' => 'Bagaimana cara melakukan pembayaran?', 'answer' => 'Setelah memilih jalur masuk dan program studi, sistem menerbitkan tagihan biaya pendaftaran. Transfer tepat sebesar nominal tagihan ke salah satu rekening resmi, lalu unggah bukti transfer pada menu Pembayaran. Bukti akan diverifikasi panitia sebelum status pembayaran berubah menjadi terverifikasi.', 'sort_order' => 3],
            ['question' => 'Berapa lama verifikasi pembayaran dan dokumen?', 'answer' => 'Verifikasi dilakukan oleh panitia pada hari kerja. Pantau status terbaru pada dashboard portal camaba.', 'sort_order' => 4],
            ['question' => 'Kapan hasil seleksi diumumkan?', 'answer' => 'Hasil seleksi hanya tampil setelah panitia mengumumkan keputusan. Tanggal pengumuman mengikuti jadwal penerimaan yang berlaku.', 'sort_order' => 5],
            ['question' => 'Apakah data dan dokumen saya aman?', 'answer' => 'Dokumen disimpan secara privat dan hanya dapat diakses oleh pemilik akun serta panitia yang berwenang.', 'sort_order' => 6],
            ['question' => 'Berapa biaya pendidikan per program studi?', 'answer' => 'Biaya pendidikan: D3 Manajemen Informatika Rp2.000.000; S1 Teknik Informatika Rp3.500.000; S1 Teknik Lingkungan, S1 Administrasi Rumah Sakit, S1 Keselamatan dan Kesehatan Kerja, S1 Pendidikan Teknologi Informasi, dan S1 Bisnis Digital masing-masing Rp3.000.000. Biaya dapat dibayar dalam 3 tahap (Tahap I 50%, Tahap II 25%, Tahap III 25%) dan dana pembangunan gratis. Hubungi panitia PMB untuk informasi lengkap.', 'sort_order' => 7],
            ['question' => 'Apakah tersedia beasiswa pendidikan?', 'answer' => 'Tersedia KIP Kuliah dan Beasiswa PEMDA dari Pemerintah Kabupaten Sumba Barat Daya, Sumba Barat, dan Sumba Tengah. Hubungi panitia PMB untuk informasi dan ketentuan masing-masing beasiswa.', 'sort_order' => 8],
            ['question' => 'Kapan saja gelombang pendaftaran dibuka?', 'answer' => 'Pendaftaran dibuka dalam 3 gelombang: Gelombang 1 (1 Desember 2026 – 27 Februari 2027), Gelombang 2 (1 Maret – 30 Juni 2027), dan Gelombang 3 (1 Juli – 16 Agustus 2027). Pantau halaman Jadwal untuk status gelombang aktif.', 'sort_order' => 9],
            ['question' => 'Fasilitas kampus apa saja yang tersedia?', 'answer' => 'Fasilitas unggulan UNMARIS meliputi ruang kuliah, ruang perpustakaan, lapangan futsal, lapangan voli, aula kampus, ruang bimbingan konseling, internet Wi-Fi, kantin, ruang live streaming & podcast/videotron, serta laboratorium multimedia, aplikasi, hardware, jaringan, K3, ARS, dan Teknik Lingkungan.', 'sort_order' => 10],
            ['question' => 'Kegiatan ekstrakurikuler dan organisasi mahasiswa apa saja?', 'answer' => 'Mahasiswa dapat mengikuti olahraga (futsal, voli, dan kegiatan olahraga lainnya), seni dan budaya (tari tradisional, musik, dan kreativitas seni), organisasi BEM dan kegiatan kepemimpinan, multimedia (fotografi, videografi, desain grafis, dan jurnalistik), serta pengembangan diri (pelatihan, seminar, kompetisi, dan kegiatan sosial).', 'sort_order' => 11],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question']],
                $faq + ['category' => 'umum', 'is_active' => true],
            );
        }
    }
}
