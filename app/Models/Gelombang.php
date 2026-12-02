<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gelombang extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Relation to applicant registrations that belong to this admission period.
     */
    public function pendaftars()
    {
        return $this->hasMany(Pendaftar::class, 'gelombang_id');
    }

    /**
     * Gelombang that is currently open for public registration.
     */
    public static function aktifSaatIni()
    {
        return self::where('is_active', true)
            ->whereDate('tgl_mulai', '<=', now())
            ->whereDate('tgl_selesai', '>=', now())
            ->orderByDesc('tgl_mulai')
            ->first();
    }

    /**
     * Whether this period is open right now (active flag AND valid dates).
     *
     * Public pages must use this instead of only checking `is_active`, so a
     * period scheduled for the future is not shown as "open".
     */
    public function isOpenNow(): bool
    {
        if (!$this->is_active || !$this->tgl_mulai || !$this->tgl_selesai) {
            return false;
        }

        $today = now()->startOfDay();

        return $this->tgl_mulai->copy()->startOfDay()->lte($today)
            && $this->tgl_selesai->copy()->endOfDay()->gte($today);
    }

    /**
     * Scope: filter admission periods by academic year label (e.g. "2026/2027").
     */
    public function scopeTahunAkademik(Builder $query, ?string $tahun): Builder
    {
        if ($tahun === null || $tahun === '') {
            return $query;
        }

        return $query->where('tahun_akademik', $tahun);
    }

    /**
     * Distinct academic year labels that can be used as admin context.
     */
    public static function tahunAkademikList(): array
    {
        return self::query()
            ->whereNotNull('tahun_akademik')
            ->where('tahun_akademik', '!=', '')
            ->distinct()
            ->orderByDesc('tahun_akademik')
            ->pluck('tahun_akademik')
            ->all();
    }

    /**
     * Academic year of the currently active admission period, if any.
     */
    public static function tahunAkademikAktif(): ?string
    {
        $tahun = self::query()
            ->where('is_active', true)
            ->whereNotNull('tahun_akademik')
            ->orderByDesc('tgl_mulai')
            ->value('tahun_akademik');

        if ($tahun) {
            return $tahun;
        }

        return self::query()
            ->whereNotNull('tahun_akademik')
            ->orderByDesc('tgl_mulai')
            ->value('tahun_akademik');
    }
}
