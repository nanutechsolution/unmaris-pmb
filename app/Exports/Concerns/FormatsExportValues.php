<?php

namespace App\Exports\Concerns;

/**
 * Shared cell formatting for commission report exports.
 *
 * Amounts that fit safely in a PHP integer stay numeric cells; anything
 * outside that range stays an exact integer string (text) so no precision
 * is ever lost through a float conversion. Text cells that/spreadsheet
 * formula prefixes are neutralized against formula injection.
 */
trait FormatsExportValues
{
    protected function numericOrText($value): int|string
    {
        $string = (string) $value;

        if (bccomp($string, '0', 0) >= 0 && bccomp($string, (string) PHP_INT_MAX, 0) <= 0) {
            return (int) $string;
        }

        if (bccomp($string, '0', 0) < 0 && bccomp($string, '-9223372036854775808', 0) >= 0) {
            return (int) $string;
        }

        return $string;
    }

    protected function safeText(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@]/', $value) && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }
}
