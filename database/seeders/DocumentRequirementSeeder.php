<?php

namespace Database\Seeders;

use App\Models\DocumentRequirement;
use Illuminate\Database\Seeder;

class DocumentRequirementSeeder extends Seeder
{
    /**
     * Persyaratan dokumen mengikuti daftar pada brosur resmi PMB
     * 2027/2028: ijazah terakhir SMA/SMK/MA, Surat Keterangan Lulus dan
     * Ijazah SMP, KTP & Kartu Keluarga, Akte Kelahiran, dan pas foto
     * terbaru 4x6 latar belakang biru. Transkrip/nilai rapor tetap
     * diterima sebagai dokumen opsional.
     */
    public function run(): void
    {
        $requirements = [
            ['code' => 'pas_foto', 'name' => 'Pas Foto', 'description' => 'Pas foto terbaru ukuran 4x6 dengan latar belakang biru (2 lembar).', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png', 'max_size_kb' => 2048, 'sort_order' => 1],
            ['code' => 'kartu_identitas', 'name' => 'Kartu Identitas (KTP)', 'description' => 'Fotocopy/scan KTP yang masih berlaku.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 2],
            ['code' => 'kartu_keluarga', 'name' => 'Kartu Keluarga', 'description' => 'Fotocopy/scan Kartu Keluarga (KK) terbaru.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 3],
            ['code' => 'ijazah', 'name' => 'Ijazah / Surat Keterangan Lulus', 'description' => 'Ijazah terakhir SMA/SMK/MA, atau Surat Keterangan Lulus bagi lulusan tahun berjalan.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 4],
            ['code' => 'ijazah_smp', 'name' => 'Ijazah SMP', 'description' => 'Fotocopy Ijazah SMP dan Surat Keterangan Lulus.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 5],
            ['code' => 'akta_kelahiran', 'name' => 'Akta Kelahiran', 'description' => 'Fotocopy Akta Kelahiran.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 6],
            ['code' => 'transkrip_nilai', 'name' => 'Transkrip / Nilai Rapor', 'description' => 'Transkrip nilai atau rapor semester akhir (opsional).', 'is_required' => false, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 7],
        ];

        foreach ($requirements as $requirement) {
            $existing = DocumentRequirement::query()->where('code', $requirement['code'])->first();

            if ($existing) {
                // Refresh content but never reactivate a requirement that an
                // administrator deliberately turned off.
                $existing->fill(array_diff_key($requirement, array_flip(['code', 'is_active'])))->save();

                continue;
            }

            DocumentRequirement::create($requirement + ['admission_period_id' => null, 'is_active' => true]);
        }
    }
}
