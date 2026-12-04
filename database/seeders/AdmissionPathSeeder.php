<?php

namespace Database\Seeders;

use App\Models\AdmissionPath;
use Illuminate\Database\Seeder;

class AdmissionPathSeeder extends Seeder
{
    public function run(): void
    {
        AdmissionPath::updateOrCreate(
            ['code' => 'reguler'],
            [
                'name' => 'Reguler',
                'description' => 'Pendaftaran reguler melalui seleksi administrasi dan seleksi akademik.',
                'is_active' => true,
                'sort_order' => 1,
            ],
        );
    }
}
