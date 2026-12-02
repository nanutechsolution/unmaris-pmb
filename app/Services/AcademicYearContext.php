<?php

namespace App\Services;

use App\Models\Gelombang;
use App\Models\Pendaftar;
use Illuminate\Database\Eloquent\Builder;

/**
 * Admin academic-year context.
 *
 * The selected academic year is stored in the admin session and enforced on
 * the server side (query scoping), never only in the UI.
 *
 * Context values:
 * - a year label (e.g. "2026/2027") -> only registrations of that year
 * - self::UNMAPPED                  -> only legacy registrations without a year
 * - self::ALL                       -> no academic-year filter
 */
class AcademicYearContext
{
    public const SESSION_KEY = 'admin_tahun_akademik';

    public const ALL = '__all__';

    public const UNMAPPED = '__unmapped__';

    /**
     * Academic year labels available in the database (newest first).
     */
    public function options(): array
    {
        return Gelombang::tahunAkademikList();
    }

    /**
     * Currently selected context for the logged-in admin.
     *
     * Falls back to a safe default that never hides legacy (unmapped) data.
     */
    public function current(): string
    {
        $value = session(self::SESSION_KEY);

        if (is_string($value)) {
            if ($value === self::ALL || $value === self::UNMAPPED) {
                return $value;
            }

            if ($value !== '' && in_array($value, $this->options(), true)) {
                return $value;
            }
        }

        return $this->defaultContext();
    }

    /**
     * Safe default context.
     *
     * While legacy records without an academic year exist, the default stays
     * on "all" so that no operational data disappears from the LIVE system.
     */
    public function defaultContext(): string
    {
        if (Pendaftar::query()->whereNull('gelombang_id')->exists()) {
            return self::ALL;
        }

        $active = Gelombang::tahunAkademikAktif();

        return $active ?: self::ALL;
    }

    /**
     * Persist the selected context in the admin session.
     */
    public function set(string $value): void
    {
        session([self::SESSION_KEY => $value]);
    }

    /**
     * Human readable label for the context selector.
     */
    public function label(?string $value = null): string
    {
        $value ??= $this->current();

        return match ($value) {
            self::ALL => 'Semua Tahun Akademik',
            self::UNMAPPED => 'Belum Terpetakan',
            default => 'Tahun Akademik ' . $value,
        };
    }

    /**
     * Apply the current context to a query.
     *
     * Only models that own a `gelombang_id` column (or a `gelombang`
     * relation) may be scoped. Global tables (users, roles, settings) are
     * intentionally left untouched.
     */
    public function apply(Builder $query): Builder
    {
        $current = $this->current();

        if ($current === self::ALL) {
            return $query;
        }

        if ($current === self::UNMAPPED) {
            return $query->tanpaTahunAkademik();
        }

        return $query->forTahunAkademik($current);
    }
}
