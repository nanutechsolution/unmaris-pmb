<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AdmissionFee;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionScheduleItem;
use App\Models\AdmissionWave;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdmissionPeriodSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('pmb.seed_period')) {
            return;
        }

        $periodConfig = config('pmb.period');
        $yearName = $periodConfig['academic_year'];

        $academicYear = AcademicYear::firstOrNew(['name' => $yearName]);
        $academicYear->fill([
            'starts_on' => $periodConfig['academic_year_start'],
            'ends_on' => $periodConfig['academic_year_end'],
        ]);
        if (! $academicYear->exists) {
            $academicYear->is_active = true;
        }
        $academicYear->save();

        $period = AdmissionPeriod::firstOrNew(['slug' => Str::slug($periodConfig['name'])]);
        $period->fill([
            'academic_year_id' => $academicYear->id,
            'name' => $periodConfig['name'],
            'description' => 'Pendaftaran mahasiswa baru '.$yearName.' Universitas Stella Maris Sumba.',
            'registration_start' => $periodConfig['registration_start'],
            'registration_end' => $periodConfig['registration_end'],
            'announcement_date' => $periodConfig['announcement_date'],
        ]);
        if (! $period->exists) {
            $period->is_active = true;
        }
        $period->save();

        $wave = AdmissionWave::firstOrNew([
            'admission_period_id' => $period->id,
            'name' => $periodConfig['wave_name'],
        ]);
        $wave->fill([
            'registration_start' => $periodConfig['registration_start'],
            'registration_end' => $periodConfig['wave_end'],
            'sort_order' => 1,
        ]);
        if (! $wave->exists) {
            $wave->is_active = true;
        }
        $wave->save();

        $amount = (float) config('pmb.fee.default');

        AdmissionPath::query()->where('is_active', true)->each(function (AdmissionPath $path) use ($period, $amount) {
            $fee = AdmissionFee::firstOrNew([
                'admission_period_id' => $period->id,
                'admission_path_id' => $path->id,
            ]);
            // Jalur Ekstensi (kelas karyawan) dikenai biaya lebih tinggi;
            // nominal tetap dapat diubah admin lewat master Jalur & Biaya.
            $fee->amount = $path->code === 'ekstensi' ? 300000 : $amount;
            if (! $fee->exists) {
                $fee->is_active = true;
            }
            $fee->save();
        });

        $schedule = [
            ['title' => 'Pendaftaran dan pengunggahan berkas', 'starts_on' => $periodConfig['registration_start'], 'ends_on' => $periodConfig['registration_end'], 'sort_order' => 1],
            ['title' => 'Verifikasi administrasi', 'starts_on' => $periodConfig['registration_end'], 'ends_on' => $periodConfig['announcement_date'], 'sort_order' => 2],
            ['title' => 'Pengumuman hasil seleksi', 'starts_on' => $periodConfig['announcement_date'], 'ends_on' => $periodConfig['announcement_date'], 'sort_order' => 3],
        ];

        foreach ($schedule as $item) {
            AdmissionScheduleItem::updateOrCreate(
                ['admission_period_id' => $period->id, 'title' => $item['title']],
                $item + ['admission_period_id' => $period->id],
            );
        }
    }
}
