<?php

namespace App\Support;

/**
 * Normalization helpers for referrer identity matching.
 *
 * Normalization exists for MATCHING ONLY: stored values are never rewritten
 * to their normalized form. Two different normalizers are kept distinct on
 * purpose:
 * - internalId (NIM/NIP) is the ONLY strong identity. Normalized equality
 *   plus the same category may auto-link records during backfill.
 * - contact/name are weak hints. They may be shown to officers as
 *   candidates but must never merge records automatically.
 */
class ReferrerIdentity
{
    public static function normalizeInternalId(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper((string) preg_replace('/[\s\-]/', '', trim($value)));

        return $normalized === '' ? null : $normalized;
    }

    public static function normalizeContact(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower((string) preg_replace('/[\s\-().]/', '', trim($value)));

        return $normalized === '' ? null : $normalized;
    }

    public static function normalizeName(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower((string) preg_replace('/\s+/', ' ', trim($value)));

        return $normalized === '' ? null : $normalized;
    }
}
