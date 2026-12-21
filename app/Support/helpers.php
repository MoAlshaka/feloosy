<?php

use App\Models\Currency;
use App\Support\Money;

if (! function_exists('money')) {
    /** Format minor units with the currency symbol, e.g. "1,234.56 ج.م". */
    function money(int|float|null $minor, ?string $code = null, bool $withSymbol = true): string
    {
        $code = strtoupper($code ?: (auth()->user()?->base_currency ?? config('feloosy.base_currency', 'EGP')));
        $unit = Currency::unitOf($code);
        $text = Money::format((int) $minor, $unit);

        if (! $withSymbol) {
            return $text;
        }

        $symbol = currency_symbol($code);

        return app()->getLocale() === 'ar' ? $text.' '.$symbol : $symbol.' '.$text;
    }
}

if (! function_exists('currency_symbol')) {
    function currency_symbol(?string $code): string
    {
        $code = strtoupper((string) $code);
        $symbols = config('feloosy.currency_symbols', []);

        if (isset($symbols[$code])) {
            return $symbols[$code];
        }

        try {
            return \App\Models\Currency::query()->where('code', $code)->value('symbol') ?: $code;
        } catch (\Throwable) {
            return $code;
        }
    }
}

if (! function_exists('money_input')) {
    /** Plain decimal string for form inputs and the API. */
    function money_input(int|float|null $minor, ?string $code = null): string
    {
        $unit = Currency::unitOf($code ?: (auth()->user()?->base_currency ?? 'EGP'));

        return Money::fromMinor((int) $minor, $unit);
    }
}

if (! function_exists('money_compact')) {
    /** Short form for chart centres: 8.3k, 1.2M. */
    function money_compact(int|float|null $minor, ?string $code = null): string
    {
        $code = strtoupper($code ?: (auth()->user()?->base_currency ?? config('feloosy.base_currency', 'EGP')));

        return \App\Support\Money::compact((int) $minor, \App\Models\Currency::unitOf($code));
    }
}

if (! function_exists('pct_of')) {
    function pct_of(int|float $part, int|float $total): float
    {
        if ($total == 0) {
            return 0.0;
        }

        return round(($part / $total) * 100, 1);
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(): bool
    {
        return app()->getLocale() === 'ar';
    }
}
