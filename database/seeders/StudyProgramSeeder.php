<?php

namespace Database\Seeders;

use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StudyProgramSeeder extends Seeder
{
    /**
     * Program studi berdasarkan brosur resmi PMB UNMARIS 2027/2028:
     * fakultas & akreditasi tercantum pada panel "Fakultas & Program
     * Studi", biaya pendidikan pada panel "Biaya Pendidikan", dan
     * deskripsi/peluang kerja pada brosur pendamping. Akreditasi hanya
     * diisi untuk program yang disebutkannya (Teknik Informatika,
     * Keselamatan dan Kesehatan Kerja, Manajemen Informatika); program
     * lain sengaja tetap kosong sampai panitia menetapkan.
     * `code` adalah identifier internal (slug), bukan kode resmi BAN-PT.
     */
    public function run(): void
    {
        $programs = [
            [
                'name' => 'Teknik Informatika',
                'degree' => 'S1',
                'faculty' => 'Fakultas Teknik',
                'accreditation' => 'Baik',
                'tuition_fee' => 3500000,
                'description' => 'Lulusan memiliki kompetensi di bidang pengembangan dan pengelolaan teknologi informasi, Software Developer, Programmer, Web Developer & Mobile App Developer.',
            ],
            [
                'name' => 'Teknik Lingkungan',
                'degree' => 'S1',
                'faculty' => 'Fakultas Teknik',
                'accreditation' => null,
                'tuition_fee' => 3000000,
                'description' => 'Fokus pada pengelolaan lingkungan, keberlanjutan, dan kesehatan lingkungan. Peluang kerjanya adalah sebagai Environmental Engineer, Konsultan Lingkungan, Analis AMDAL, Pengelola Limbah, Staf Dinas Lingkungan dan Sustainability Officer.',
            ],
            [
                'name' => 'Administrasi Rumah Sakit',
                'degree' => 'S1',
                'faculty' => 'Fakultas Kesehatan',
                'accreditation' => null,
                'tuition_fee' => 3000000,
                'description' => 'Mencetak tenaga profesional di bidang manajemen layanan kesehatan seperti Konsultan Manajemen Kesehatan, Manajer Rekam Medis dan Administrator Rumah Sakit.',
            ],
            [
                'name' => 'Keselamatan dan Kesehatan Kerja',
                'degree' => 'S1',
                'faculty' => 'Fakultas Kesehatan',
                'accreditation' => 'Unggul',
                'tuition_fee' => 3000000,
                'description' => 'Fokus pada keselamatan kerja dan pencegahan kecelakaan kerja seperti Ahli K3 Umum, Safety Officer, HSE Officer, Safety Inspector, Risk Assessment Officer, Auditor SMK3, Konsultan K3, Staf K3 Industri dan Konstruksi.',
            ],
            [
                'name' => 'Pendidikan Teknologi Informasi',
                'degree' => 'S1',
                'faculty' => 'Fakultas Keguruan',
                'accreditation' => null,
                'tuition_fee' => 3000000,
                'description' => 'Menyiapkan pendidik profesional di bidang TIK dan teknologi pendidikan seperti Guru TIK / Informatika (SMP/SMA/SMK), Instruktur Komputer, Pengembang Media Pembelajaran Digital, Teknisi Laboratorium Komputer dan Trainer IT.',
            ],
            [
                'name' => 'Bisnis Digital',
                'degree' => 'S1',
                'faculty' => 'Fakultas Ekonomi',
                'accreditation' => null,
                'tuition_fee' => 3000000,
                'description' => 'Menggabungkan manajemen bisnis, teknologi, dan pemasaran digital, E-Commerce Specialist, Business Analyst dan Digital Business Consultant.',
            ],
            [
                'name' => 'Manajemen Informatika',
                'degree' => 'D3',
                'faculty' => 'Fakultas Ekonomi',
                'accreditation' => 'Baik',
                'tuition_fee' => 2000000,
                'description' => 'Berorientasi pada keterampilan praktis pengelolaan sistem informasi seperti Operator Database, Staf IT Perkantoran dan Staf Pengolahan Data.',
            ],
        ];

        foreach ($programs as $index => $program) {
            $code = Str::slug($program['name']);

            // Match by the stable code, not the display name, so renaming a
            // program from the admin panel never collides with a re-seed.
            // Baris yang sudah ada hanya dilengkapi kolom yang masih kosong
            // (fakultas/akreditasi/deskripsi/biaya dari brosur) agar editan
            // admin seperti penonaktifan, nama, kuota, dan urutan utuh.
            $existing = StudyProgram::query()
                ->where('code', $code)
                ->orWhere('name', $program['name'])
                ->first();

            if ($existing) {
                $fill = [];
                foreach (['faculty', 'accreditation', 'description', 'tuition_fee'] as $field) {
                    if ($program[$field] !== null && blank($existing->{$field})) {
                        $fill[$field] = $program[$field];
                    }
                }

                if ($fill !== []) {
                    $existing->fill($fill)->save();
                }

                continue;
            }

            StudyProgram::create([
                'code' => $code,
                'name' => $program['name'],
                'degree' => $program['degree'],
                'faculty' => $program['faculty'],
                'accreditation' => $program['accreditation'],
                'tuition_fee' => $program['tuition_fee'],
                'description' => $program['description'],
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
