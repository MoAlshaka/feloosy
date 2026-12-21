<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['EGP', 'جنيه مصري', 'Egyptian Pound', 'ج.م', 2],
            ['USD', 'دولار أمريكي', 'US Dollar', '$', 2],
            ['EUR', 'يورو', 'Euro', '€', 2],
            ['SAR', 'ريال سعودي', 'Saudi Riyal', 'ر.س', 2],
            ['AED', 'درهم إماراتي', 'UAE Dirham', 'د.إ', 2],
            ['GBP', 'جنيه إسترليني', 'Pound Sterling', '£', 2],
            ['KWD', 'دينار كويتي', 'Kuwaiti Dinar', 'د.ك', 3],
            ['QAR', 'ريال قطري', 'Qatari Riyal', 'ر.ق', 2],
            ['TRY', 'ليرة تركية', 'Turkish Lira', '₺', 2],
        ];

        foreach ($currencies as [$code, $ar, $en, $symbol, $unit]) {
            Currency::updateOrCreate(['code' => $code], [
                'name_ar' => $ar,
                'name_en' => $en,
                'symbol' => $symbol,
                'minor_unit' => $unit,
                'is_active' => true,
            ]);
        }
    }
}
