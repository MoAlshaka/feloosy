<?php

namespace App\Services;

use App\Exceptions\MissingExchangeRateException;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;

class FxService
{
    /**
     * The rate that applies to a currency on a given day: one unit of the
     * currency in the user's base currency. Rates are looked up as of the
     * transaction date, and the newest rate on or before that date wins, so
     * editing a rate later never rewrites history that was already booked.
     */
    public function rate(User $user, string $currency, CarbonInterface $date): string
    {
        $currency = strtoupper($currency);

        if ($currency === strtoupper($user->base_currency)) {
            return '1';
        }

        $row = ExchangeRate::query()
            ->where('user_id', $user->id)
            ->where('currency_code', $currency)
            ->whereDate('effective_date', '<=', $date->toDateString())
            ->orderByDesc('effective_date')
            ->first();

        if (! $row) {
            throw new MissingExchangeRateException($currency, $date->toDateString());
        }

        return (string) $row->rate;
    }

    /** @return array{rate: string, base_minor: int} */
    public function toBase(User $user, int $minor, string $currency, CarbonInterface $date): array
    {
        $rate = $this->rate($user, $currency, $date);
        $baseMinor = Money::convert(
            $minor,
            Currency::unitOf($currency),
            $rate,
            Currency::unitOf($user->base_currency),
        );

        return ['rate' => $rate, 'base_minor' => $baseMinor];
    }

    /** Cross rate between two currencies, via the base currency. */
    public function crossRate(User $user, string $from, string $to, CarbonInterface $date): string
    {
        $fromRate = $this->rate($user, $from, $date);
        $toRate = $this->rate($user, $to, $date);

        if (bccomp($toRate, '0', 12) === 0) {
            return '0';
        }

        return bcdiv($fromRate, $toRate, 12);
    }

    /** Latest known rate for a currency, for valuing balances today. */
    public function latestRate(User $user, string $currency): ?string
    {
        $currency = strtoupper($currency);

        if ($currency === strtoupper($user->base_currency)) {
            return '1';
        }

        $rate = ExchangeRate::query()
            ->where('user_id', $user->id)
            ->where('currency_code', $currency)
            ->orderByDesc('effective_date')
            ->value('rate');

        return $rate === null ? null : (string) $rate;
    }
}
