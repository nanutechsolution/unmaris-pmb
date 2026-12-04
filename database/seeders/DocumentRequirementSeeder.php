<?php

namespace Database\Seeders;

use App\Models\DocumentRequirement;
use Illuminate\Database\Seeder;

class DocumentRequirementSeeder extends Seeder
{
    public function run(): void
    {
        $requirements = [
            ['code' => 'pas_foto', 'name' => 'Pas Foto', 'description' => 'Pas foto berwarna terbaru dengan latar merah atau biru.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png', 'max_size_kb' => 2048, 'sort_order' => 1],
            ['code' => 'kartu_identitas', 'name' => 'Kartu Identitas (KTP)', 'description' => 'Scan KTP yang masih berlaku.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 2],
            ['code' => 'kartu_keluarga', 'name' => 'Kartu Keluarga', 'description' => 'Scan Kartu Keluarga terbaru.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 3],
            ['code' => 'ijazah', 'name' => 'Ijazah / Surat Keterangan Lulus', 'description' => 'Ijazah SMA/SMK/MA atau Surat Keterangan Lulus.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 4],
            ['code' => 'transkrip_nilai', 'name' => 'Transkrip / Nilai Rapor', 'description' => 'Transkrip nilai atau rapor semester akhir.', 'is_required' => true, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 5],
            ['code' => 'akta_kelahiran', 'name' => 'Akta Kelahiran', 'description' => 'Dokumen pendukung identitas (opsional).', 'is_required' => false, 'allowed_extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 5120, 'sort_order' => 6],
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
