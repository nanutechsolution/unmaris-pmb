<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class StudyProgram extends Model
{
    protected $guarded = ['id'];

    /**
     * Canonical study programs used as a safe fallback when the
     * `study_programs` table has not been seeded yet.
     *
     * This prevents the public registration wizard from rendering an empty
     * study-program dropdown, which would make registration impossible.
     */
    public const DEFAULTS = [
        ['name' => 'Teknik Informatika', 'degree' => 'S1'],
        ['name' => 'Manajemen Informatika', 'degree' => 'D3'],
        ['name' => 'Teknik Lingkungan', 'degree' => 'S1'],
        ['name' => 'Bisnis Digital', 'degree' => 'S1'],
        ['name' => 'Administrasi Rumah Sakit', 'degree' => 'S1'],
        ['name' => 'Keselamatan dan Kesehatan Kerja', 'degree' => 'S1'],
        ['name' => 'Pendidikan Teknologi Informasi', 'degree' => 'S1'],
    ];

    /**
     * Active study programs for public-facing dropdowns.
     *
     * Falls back to the canonical list when no active row exists, so a fresh
     * or not-yet-seeded environment still allows applicants to choose a
     * program. Existing databases are unaffected.
     */
    public static function activeList(): Collection
    {
        $programs = static::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return $programs->isNotEmpty() ? $programs : static::defaults();
    }

    /**
     * All study programs (including inactive ones) for administrative screens
     * that may need to display historical values.
     */
    public static function allList(): Collection
    {
        $programs = static::query()->orderBy('name')->get();

        return $programs->isNotEmpty() ? $programs : static::defaults();
    }

    /**
     * Fallback list as plain objects with `name` and `degree` attributes.
     */
    public static function defaults(): Collection
    {
        return collect(self::DEFAULTS)->map(fn (array $program) => (object) $program);
    }

    /**
     * Display metadata (icon, short description, background class) for a
     * program name. Unknown programs get a neutral default so newly added
     * programs still render on the public home page.
     */
    public static function metaFor(?string $name): array
    {
        $map = [
            'Teknik Informatika' => [
                'icon' => '💻',
                'desc' => 'Software Engineering, AI, IoT.',
                'bg' => 'bg-blue-100',
            ],
            'Manajemen Informatika' => [
                'icon' => '📊',
                'desc' => 'Sistem Informasi Praktis & Database.',
                'bg' => 'bg-blue-100',
            ],
            'Teknik Lingkungan' => [
                'icon' => '🌱',
                'desc' => 'Rekayasa Lingkungan Berkelanjutan.',
                'bg' => 'bg-green-100',
            ],
            'Bisnis Digital' => [
                'icon' => '📈',
                'desc' => 'E-Commerce & Digital Marketing.',
                'bg' => 'bg-yellow-100',
            ],
            'Administrasi Rumah Sakit' => [
                'icon' => '🏥',
                'desc' => 'Manajemen Rumah Sakit Profesional.',
                'bg' => 'bg-red-100',
            ],
            'Keselamatan dan Kesehatan Kerja' => [
                'icon' => '⛑️',
                'desc' => 'Keselamatan & Kesehatan Kerja.',
                'bg' => 'bg-red-100',
            ],
            'Pendidikan Teknologi Informasi' => [
                'icon' => '🎓',
                'desc' => 'Guru TIK Kompeten & Berkarakter.',
                'bg' => 'bg-purple-100',
            ],
        ];

        return $map[$name] ?? [
            'icon' => '🎓',
            'desc' => 'Program studi pilihan untuk masa depanmu.',
            'bg' => 'bg-gray-100',
        ];
    }
}