<?php

namespace Database\Seeders;

use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class StudyProgramSeeder extends Seeder
{
    /**
     * Program studi yang sudah tercatat pada data proyek. Akreditasi dan
     * fakultas sengaja dikosongkan karena belum tersedia/terverifikasi.
     * `code` adalah identifier internal (slug), bukan kode resmi BAN-PT.
     */
    public function run(): void
    {
        $programs = [
            ['name' => 'Teknik Informatika', 'degree' => 'S1'],
            ['name' => 'Manajemen Informatika', 'degree' => 'D3'],
            ['name' => 'Teknik Lingkungan', 'degree' => 'S1'],
            ['name' => 'Bisnis Digital', 'degree' => 'S1'],
            ['name' => 'Administrasi Rumah Sakit', 'degree' => 'S1'],
            ['name' => 'Keselamatan dan Kesehatan Kerja', 'degree' => 'S1'],
            ['name' => 'Pendidikan Teknologi Informasi', 'degree' => 'S1'],
        ];

        foreach ($programs as $index => $program) {
            $code = Str::slug($program['name']);

            // Match by the stable code, not the display name, so renaming a
            // program from the admin panel never collides with a re-seed.
            // Existing rows are left untouched to preserve admin edits such as
            // deactivation, name, quota, and accreditation.
            if (StudyProgram::query()->where('code', $code)->orWhere('name', $program['name'])->exists()) {
                continue;
            }

            StudyProgram::create([
                'code' => $code,
                'name' => $program['name'],
                'degree' => $program['degree'],
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
