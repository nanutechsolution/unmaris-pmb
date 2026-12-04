<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            StudyProgramSeeder::class,
            AdmissionPathSeeder::class,
            DocumentRequirementSeeder::class,
            PaymentMethodSeeder::class,
            AdmissionPeriodSeeder::class,
            SiteSettingSeeder::class,
            ContactPersonSeeder::class,
            FaqSeeder::class,
        ]);
    }
}
