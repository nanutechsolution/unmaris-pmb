<?php

namespace Database\Seeders;

use App\Models\AdmissionPath;
use App\Models\AdmissionPathProgram;
use App\Models\AdmissionPeriod;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Default study-program availability per admission path for the seeded
 * period. Reguler opens every active program; Ekstensi (working-student
 * classes) opens a subset. Admins adjust this in Jalur & Biaya.
 */
class AdmissionPathProgramSeeder extends Seeder
{
    public function run(): void
    {
        $period = AdmissionPeriod::query()
            ->where('slug', Str::slug(config('pmb.period.name')))
            ->first();

        if (! $period) {
            return;
        }

        $reguler = AdmissionPath::query()->where('code', 'reguler')->first();
        $ekstensi = AdmissionPath::query()->where('code', 'ekstensi')->first();

        if ($reguler) {
            foreach (StudyProgram::query()->get() as $program) {
                AdmissionPathProgram::updateOrCreate(
                    [
                        'admission_period_id' => $period->id,
                        'admission_path_id' => $reguler->id,
                        'study_program_id' => $program->id,
                    ],
                    ['is_active' => true],
                );
            }
        }

        if ($ekstensi) {
            $ekstensiCodes = [
                'teknik-informatika',
                'manajemen-informatika',
                'bisnis-digital',
                'pendidikan-teknologi-informasi',
            ];

            foreach (StudyProgram::query()->whereIn('code', $ekstensiCodes)->get() as $program) {
                AdmissionPathProgram::updateOrCreate(
                    [
                        'admission_period_id' => $period->id,
                        'admission_path_id' => $ekstensi->id,
                        'study_program_id' => $program->id,
                    ],
                    ['is_active' => true],
                );
            }
        }
    }
}
