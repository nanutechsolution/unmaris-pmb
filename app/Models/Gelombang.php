<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gelombang extends Model
{
    use HasFactory;

    public const STATUS_DIBUKA = 'dibuka';

    public const STATUS_AKAN_DATANG = 'akan_datang';

    public const STATUS_DITUTUP = 'ditutup';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_LABELS = [
        self::STATUS_DIBUKA => 'Sedang Dibuka',
        self::STATUS_AKAN_DATANG => 'Akan Datang',
        self::STATUS_DITUTUP => 'Ditutup',
        self::STATUS_SELESAI => 'Selesai',
    ];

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
        return self::query()
            ->status(self::STATUS_DIBUKA)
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
        return $this->status() === self::STATUS_DIBUKA;
    }

    /**
     * Single source of truth for the public/admin status of a period.
     *
     * Order of evaluation (matches the PMB business rules):
     * 1. Dates are mandatory; an incomplete period is treated as closed.
     * 2. A period whose end date has passed is always SELESAI.
     * 3. A period that has not started yet is AKAN_DATANG (even when the
     *    admin has not published it, so next-year schedules stay visible).
     * 4. Inside its window, the admin switch decides between DIBUKA and
     *    DITUTUP. A manual close can never reopen a period.
     */
    public function status(): string
    {
        if (! $this->tgl_mulai || ! $this->tgl_selesai) {
            return self::STATUS_DITUTUP;
        }

        $today = now()->startOfDay();
        $mulai = $this->tgl_mulai->copy()->startOfDay();
        $selesai = $this->tgl_selesai->copy()->endOfDay();

        if ($selesai->lt($today)) {
            return self::STATUS_SELESAI;
        }

        if ($mulai->gt($today)) {
            return self::STATUS_AKAN_DATANG;
        }

        return $this->is_active ? self::STATUS_DIBUKA : self::STATUS_DITUTUP;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status()] ?? 'Tidak Diketahui';
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status()) {
            self::STATUS_DIBUKA => 'bg-green-100 text-green-800 border-green-600',
            self::STATUS_AKAN_DATANG => 'bg-amber-100 text-amber-800 border-amber-500',
            self::STATUS_DITUTUP => 'bg-red-100 text-red-700 border-red-500',
            default => 'bg-gray-100 text-gray-600 border-gray-400',
        };
    }

    /**
     * Registration is only possible for a published period inside its window.
     */
    public function canRegister(): bool
    {
        return $this->status() === self::STATUS_DIBUKA;
    }

    /**
     * Scope: filter by derived status. Mutually exclusive conditions, so the
     * result always matches status() without loading every row in PHP.
     */
    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        $today = now()->toDateString();

        return match ($status) {
            self::STATUS_DIBUKA => $query
                ->where('is_active', true)
                ->whereDate('tgl_mulai', '<=', $today)
                ->whereDate('tgl_selesai', '>=', $today),
            self::STATUS_AKAN_DATANG => $query
                ->whereDate('tgl_mulai', '>', $today)
                ->whereDate('tgl_selesai', '>=', $today),
            self::STATUS_DITUTUP => $query
                ->where('is_active', false)
                ->whereDate('tgl_mulai', '<=', $today)
                ->whereDate('tgl_selesai', '>=', $today),
            self::STATUS_SELESAI => $query
                ->whereDate('tgl_selesai', '<', $today),
            default => $query,
        };
    }

    /**
     * Scope: periods that are still relevant (not finished yet).
     */
    public function scopeBelumSelesai(Builder $query): Builder
    {
        return $query->whereDate('tgl_selesai', '>=', now()->toDateString());
    }

    /**
     * Scope: the schedule that may be shown on the public page.
     *
     * Backend filtering (never CSS/JS): only periods that have not finished
     * and that belong to the current PMB academic year or a later one.
     * When no academic year is configured at all, the non-finished periods
     * are still returned so an unlabeled database does not produce a blank
     * page.
     */
    public function scopeJadwalPublik(Builder $query): Builder
    {
        $tahun = self::tahunAkademikPublik();

        $query->belumSelesai();

        if ($tahun !== null) {
            $query->whereNotNull('tahun_akademik')
                ->where('tahun_akademik', '>=', $tahun);
        }

        return $query->orderBy('tgl_mulai');
    }

    /**
     * Academic year that the public PMB page should follow.
     *
     * It is derived from the configured period data (academic year labels and
     * dates), not from the calendar year:
     * 1. the academic year of a period whose window contains today
     *    (open or manually closed - the year itself is still current);
     * 2. otherwise the academic year of the nearest upcoming period;
     * 3. otherwise null (nothing relevant to show).
     */
    public static function tahunAkademikPublik(): ?string
    {
        $today = now()->toDateString();

        $currentQuery = self::query()
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->orderByDesc('tgl_mulai');

        $current = (clone $currentQuery)
            ->whereNotNull('tahun_akademik')
            ->where('tahun_akademik', '!=', '')
            ->value('tahun_akademik');

        if ($current) {
            return $current;
        }

        // A period is running but has no academic year label yet (legacy
        // data). Stay in "all unfinished periods" mode instead of jumping to
        // a future academic year and hiding the running registration.
        if ((clone $currentQuery)->exists()) {
            return null;
        }

        $upcoming = self::query()
            ->whereDate('tgl_mulai', '>', $today)
            ->whereNotNull('tahun_akademik')
            ->where('tahun_akademik', '!=', '')
            ->orderBy('tgl_mulai')
            ->value('tahun_akademik');

        return $upcoming ?: null;
    }

    /**
     * Derived statuses available as admin filter options.
     */
    public static function statusOptions(): array
    {
        return self::STATUS_LABELS;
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
     *
     * Prefers the period open right now, then the nearest published upcoming
     * period, and only then falls back to the newest label in the database.
     */
    public static function tahunAkademikAktif(): ?string
    {
        $today = now()->toDateString();

        $tahun = self::query()
            ->where('is_active', true)
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->whereNotNull('tahun_akademik')
            ->orderByDesc('tgl_mulai')
            ->value('tahun_akademik');

        if ($tahun) {
            return $tahun;
        }

        $tahun = self::query()
            ->where('is_active', true)
            ->whereDate('tgl_mulai', '>', $today)
            ->whereNotNull('tahun_akademik')
            ->orderBy('tgl_mulai')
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
