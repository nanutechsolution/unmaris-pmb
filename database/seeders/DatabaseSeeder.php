<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            AccessSeeder::class,
            StudyProgramSeeder::class,
            AdmissionPathSeeder::class,
            DocumentRequirementSeeder::class,
            PaymentMethodSeeder::class,
            AdmissionPeriodSeeder::class,
            SiteSettingSeeder::class,
            FaqSeeder::class,
        ]);
    }
}
