<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Services\FxService;
use Illuminate\Http\Request;

class CurrencyController extends Controller
{
    public function __construct(private readonly FxService $fx) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'base_currency' => $user->base_currency,
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->get()->map(fn ($currency) => [
                'code' => $currency->code,
                'name' => $currency->label(),
                'symbol' => $currency->symbol,
                'minor_unit' => $currency->minor_unit,
                'is_base' => strtoupper($currency->code) === strtoupper($user->base_currency),
                'latest_rate' => $this->fx->latestRate($user, $currency->code),
            ]),
            'rates' => $user->exchangeRates()->orderByDesc('effective_date')->get()->map(fn ($rate) => [
                'id' => $rate->id,
                'currency_code' => $rate->currency_code,
                'rate' => (string) $rate->rate,
                'effective_date' => $rate->effective_date->format('Y-m-d'),
            ]),
        ]);
    }

    public function storeRate(Request $request)
    {
        $data = $request->validate([
            'currency_code' => ['required', 'string', 'size:3'],
            'rate' => ['required', 'numeric', 'gt:0'],
            'effective_date' => ['required', 'date'],
        ]);

        $code = strtoupper($data['currency_code']);

        if ($code === strtoupper($request->user()->base_currency)) {
            return response()->json(['message' => __('settings.rate_same_as_base')], 422);
        }

        $rate = ExchangeRate::updateOrCreate(
            ['user_id' => $request->user()->id, 'currency_code' => $code, 'effective_date' => $data['effective_date']],
            ['rate' => $data['rate']],
        );

        return response()->json(['rate' => ['id' => $rate->id, 'currency_code' => $rate->currency_code, 'rate' => (string) $rate->rate]], 201);
    }

    public function destroyRate(Request $request, ExchangeRate $rate)
    {
        abort_if($rate->user_id !== $request->user()->id, 404);
        $rate->delete();

        return response()->json(['message' => 'deleted']);
    }
}
