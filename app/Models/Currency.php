<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = ['code', 'name_ar', 'name_en', 'symbol', 'minor_unit', 'is_active'];

    protected $casts = [
        'minor_unit' => 'integer',
        'is_active' => 'boolean',
    ];

    /** @var array<string, int>|null */
    private static ?array $unitCache = null;

    /**
     * Minor unit (decimal places) for a currency code. Falls back to 2 when the
     * currency table has not been seeded yet.
     */
    public static function unitOf(?string $code): int
    {
        $code = strtoupper((string) $code);

        if (self::$unitCache === null) {
            try {
                self::$unitCache = self::query()->pluck('minor_unit', 'code')
                    ->map(fn ($unit) => (int) $unit)
                    ->all();
            } catch (\Throwable) {
                self::$unitCache = [];
            }
        }

        return self::$unitCache[$code] ?? 2;
    }

    public static function forgetUnitCache(): void
    {
        self::$unitCache = null;
    }

    public function label(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $locale === 'ar' ? $this->name_ar : $this->name_en;
    }
}
