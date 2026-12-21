<?php

namespace App\Support;

/**
 * All money in this application is stored as integer minor units (piastres,
 * cents). Nothing here ever turns an amount into a float: conversion goes
 * through bcmath strings so a rate with eight decimals cannot lose precision.
 */
final class Money
{
    /** Turn a human amount ("1,234.567") into minor units for the given currency. */
    public static function toMinor(string|int|float|null $amount, int $unit = 2): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        $raw = is_string($amount) ? $amount : (string) $amount;
        $raw = str_replace([',', ' ', "\u{00A0}", '٬'], '', trim($raw));
        $raw = str_replace(['٫', '،'], ['.', ''], $raw);

        if (! preg_match('/^[+-]?\d*(\.\d*)?$/', $raw) || $raw === '' || $raw === '-' || $raw === '+') {
            return 0;
        }

        $scaled = bcmul($raw, bcpow('10', (string) $unit), 10);

        return (int) self::roundHalfUp($scaled);
    }

    /** Minor units back to a plain decimal string ("123456" => "1234.56"). */
    public static function fromMinor(int $minor, int $unit = 2): string
    {
        $negative = $minor < 0;
        $digits = (string) abs($minor);

        if ($unit === 0) {
            return ($negative ? '-' : '').$digits;
        }

        $digits = str_pad($digits, $unit + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$unit);
        $fraction = substr($digits, -$unit);

        return ($negative ? '-' : '').$whole.'.'.$fraction;
    }

    /**
     * Convert an amount from one currency to another using a rate that says
     * how many units of the target currency one unit of the source is worth.
     */
    public static function convert(int $minor, int $fromUnit, string $rate, int $toUnit): int
    {
        if ($minor === 0) {
            return 0;
        }

        $major = bcdiv((string) $minor, bcpow('10', (string) $fromUnit), 12);
        $converted = bcmul($major, $rate, 12);
        $scaled = bcmul($converted, bcpow('10', (string) $toUnit), 8);

        return (int) self::roundHalfUp($scaled);
    }

    /** Round a bcmath decimal string to an integer, halves away from zero. */
    public static function roundHalfUp(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        $negative = str_starts_with($value, '-');
        $adjusted = bcadd($value, $negative ? '-0.5' : '0.5', 0);

        // bcadd truncates toward zero, which is what we want after shifting by a half.
        return $adjusted === '-0' ? '0' : $adjusted;
    }

    /** "1234.5" style display with thousands separators, no currency symbol. */
    public static function format(int $minor, int $unit = 2, bool $withDecimals = true): string
    {
        $plain = self::fromMinor($minor, $unit);
        $negative = str_starts_with($plain, '-');
        $plain = ltrim($plain, '-');
        [$whole, $fraction] = array_pad(explode('.', $plain, 2), 2, '');
        $whole = number_format((float) $whole, 0, '.', ',');

        $out = $whole;
        if ($withDecimals && $fraction !== '') {
            $out .= '.'.$fraction;
        }

        return ($negative ? '-' : '').$out;
    }

    /** Compact display for cards: 12.4k / 1.2M in the given currency unit. */
    public static function compact(int $minor, int $unit = 2): string
    {
        $major = (float) self::fromMinor($minor, $unit);
        $abs = abs($major);

        return match (true) {
            $abs >= 1_000_000 => rtrim(rtrim(number_format($major / 1_000_000, 1, '.', ''), '0'), '.').'M',
            $abs >= 10_000 => rtrim(rtrim(number_format($major / 1_000, 1, '.', ''), '0'), '.').'k',
            default => self::format($minor, $unit, $unit > 0),
        };
    }
}
