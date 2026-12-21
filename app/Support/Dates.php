<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * Dates travel as dd/mm/yyyy in the interface and as yyyy-mm-dd in the
 * database. Native date inputs render in the browser's locale, which gives a
 * different format for Arabic and English, so the interface uses plain text
 * fields and these two helpers own the conversion.
 */
class Dates
{
    public const PLACEHOLDER = 'dd/mm/yyyy';

    /** Anything the app can read as a date, shown as dd/mm/yyyy for the interface. */
    public static function toInput(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        $text = trim((string) $value);

        if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$#', $text, $m)
            && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%02d/%02d/%04d', (int) $m[1], (int) $m[2], (int) $m[3]);
        }

        try {
            return CarbonImmutable::parse($text)->format('d/m/Y');
        } catch (Throwable) {
            return $text;
        }
    }

    /**
     * dd/mm/yyyy (also d/m/yyyy, dd-mm-yyyy, dd.mm.yyyy) to yyyy-mm-dd.
     * Returns null when the value is not a written date, so the caller can
     * leave it untouched and let validation report it.
     */
    public static function parse(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = trim($value);

        if (! preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$#', $text, $m)) {
            return null;
        }

        $day = (int) $m[1];
        $month = (int) $m[2];
        $year = (int) $m[3];

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
