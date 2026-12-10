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

        foreach ($periodConfig['waves'] as $index => $waveConfig) {
            $wave = AdmissionWave::firstOrNew([
                'admission_period_id' => $period->id,
                'name' => $waveConfig['name'],
            ]);
            $wave->fill([
                'registration_start' => $waveConfig['registration_start'],
                'registration_end' => $waveConfig['registration_end'],
                'sort_order' => $index + 1,
            ]);
            if (! $wave->exists) {
                $wave->is_active = true;
            }
            $wave->save();
        }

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

        // Jadwal publik mengikuti tiga gelombang pada brosur resmi PMB
        // 2027/2028. Item generik lama diganti agar tidak menampilkan
        // tanggal usang; tanggal pengumuman tetap dari konfigurasi periode
        // dan dapat diubah panitia dari panel admin.
        AdmissionScheduleItem::query()->where('admission_period_id', $period->id)->delete();

        $schedule = [];
        foreach ($periodConfig['waves'] as $index => $waveConfig) {
            $schedule[] = [
                'title' => 'Pendaftaran '.$waveConfig['name'],
                'starts_on' => $waveConfig['registration_start'],
                'ends_on' => $waveConfig['registration_end'],
                'sort_order' => $index + 1,
            ];
        }
        $schedule[] = ['title' => 'Pengumuman hasil seleksi', 'starts_on' => $periodConfig['announcement_date'], 'ends_on' => $periodConfig['announcement_date'], 'sort_order' => count($schedule) + 1];

        foreach ($schedule as $item) {
            AdmissionScheduleItem::updateOrCreate(
                ['admission_period_id' => $period->id, 'title' => $item['title']],
                $item + ['admission_period_id' => $period->id],
            );
        }
    }
}
