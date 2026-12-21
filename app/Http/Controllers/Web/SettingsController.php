<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'currencies' => Currency::query()->where('is_active', true)->orderBy('code')->get(),
            'rates' => $user->exchangeRates()->orderBy('currency_code')->orderByDesc('effective_date')->get(),
            'accountsCount' => $user->accounts()->count(),
            'transactionsCount' => $user->transactions()->count(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'base_currency' => ['required', 'string', 'size:3'],
            'locale' => ['required', Rule::in(['ar', 'en'])],
            'daily_nudge_enabled' => ['nullable', 'boolean'],
            'daily_nudge_time' => ['required', 'date_format:H:i'],
            'remind_before_days' => ['required', 'integer', 'min:0', 'max:30'],
        ]);

        $user->update([
            'name' => $data['name'],
            'base_currency' => strtoupper($data['base_currency']),
            'locale' => $data['locale'],
            'daily_nudge_enabled' => (bool) ($data['daily_nudge_enabled'] ?? false),
            'daily_nudge_time' => $data['daily_nudge_time'],
            'remind_before_days' => $data['remind_before_days'],
        ]);

        $request->session()->put('locale', $data['locale']);

        return redirect()->route('settings.index')->with('status', __('settings.saved'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $data['password']]);

        return redirect()->route('settings.index')->with('status', __('settings.password_changed'));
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
            return back()->withErrors(['currency_code' => __('settings.rate_same_as_base')]);
        }

        ExchangeRate::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'currency_code' => $code,
                'effective_date' => $data['effective_date'],
            ],
            ['rate' => $data['rate']],
        );

        return redirect()->route('settings.index')->with('status', __('settings.rate_saved'));
    }

    public function destroyRate(Request $request, int $id)
    {
        $rate = ExchangeRate::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $rate->delete();

        return redirect()->route('settings.index')->with('status', __('settings.rate_deleted'));
    }
}
