<?php

namespace Database\Seeders;

use App\Models\AdmissionPath;
use App\Models\ReferralCategory;
use App\Models\ReferralCommissionRule;
use Illuminate\Database\Seeder;

/**
 * Referrer categories and commission rules for officer-recorded referrals.
 *
 * Category names follow the current operational taxonomy. Amounts mirror
 * the previously configured entitlements under their renamed equivalents
 * (Mahasiswa Aktif = Mahasiswa, Tenaga Kependidikan / Pegawai = former
 * Staf, Mitra Eksternal = Mitra) — changing entitlements remains an
 * explicit admin decision in Referensi & Komisi. categories without a
 * rule (including Petugas PMB) earn no commission.
 *
 * Legacy category rows stay in the database (deactivated) so historical
 * applications and commissions keep their snapshot references.
 */
class ReferralSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Mahasiswa Aktif' => 1,
            'Alumni' => 2,
            'Dosen' => 3,
            'Tenaga Kependidikan / Pegawai' => 4,
            'Petugas PMB' => 5,
            'Mitra Eksternal' => 6,
            'Keluarga / Kerabat' => 7,
            'Lainnya' => 8,
        ];

        $byName = [];
        foreach ($categories as $name => $order) {
            $byName[$name] = ReferralCategory::updateOrCreate(
                ['name' => $name],
                ['sort_order' => $order, 'is_active' => true],
            );
        }

        // Superseded names from the previous taxonomy: keep the rows for
        // history, but stop offering them for new recordings.
        ReferralCategory::query()
            ->whereIn('name', ['Mahasiswa', 'Satpam', 'Staf / Tenaga Kependidikan', 'Mitra'])
            ->update(['is_active' => false]);

        // path code => [category name => amount]
        $rules = [
            'reguler' => [
                'Mahasiswa Aktif' => 100000,
                'Dosen' => 100000,
                'Tenaga Kependidikan / Pegawai' => 50000,
                'Mitra Eksternal' => 100000,
            ],
            'ekstensi' => [
                'Mahasiswa Aktif' => 150000,
                'Dosen' => 150000,
                'Tenaga Kependidikan / Pegawai' => 75000,
                'Mitra Eksternal' => 150000,
            ],
        ];

        foreach ($rules as $pathCode => $categoryAmounts) {
            $path = AdmissionPath::query()->where('code', $pathCode)->first();
            if (! $path) {
                continue;
            }

            foreach ($categoryAmounts as $categoryName => $amount) {
                ReferralCommissionRule::updateOrCreate(
                    [
                        'admission_path_id' => $path->id,
                        'referral_category_id' => $byName[$categoryName]->id,
                    ],
                    ['amount' => $amount, 'is_active' => true],
                );
            }
        }
    }
}
