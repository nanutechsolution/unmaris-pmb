<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AccessSeeder::class,
            AdminUserSeeder::class,
            StudyProgramSeeder::class,
            FacilitySeeder::class,
            AdmissionPathSeeder::class,
            DocumentRequirementSeeder::class,
            PaymentMethodSeeder::class,
            AdmissionPeriodSeeder::class,
            AdmissionPathProgramSeeder::class,
            ReferralSeeder::class,
            SiteSettingSeeder::class,
            FaqSeeder::class,
            CommitteeContactSeeder::class,
        ]);
    }
}
