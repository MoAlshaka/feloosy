<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\RecurringRule;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('bills.index', [
            'rules' => $user->recurringRules()->with(['account', 'category'])->orderBy('next_run_on')->get(),
            'accounts' => $user->accounts,
            'categories' => $user->categories,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'account_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'frequency' => ['required', Rule::in(RecurringRule::FREQUENCIES)],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'due_month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'starts_on' => ['required', 'date'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
            'auto_generate' => ['nullable', 'boolean'],
        ]);

        $account = $user->accounts()->findOrFail($data['account_id']);
        $startsOn = CarbonImmutable::parse($data['starts_on']);

        RecurringRule::create([
            'user_id' => $user->id,
            'account_id' => $account->id,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'title' => $data['title'],
            'amount_minor' => Money::toMinor($data['amount'], Currency::unitOf($account->currency_code)),
            'currency_code' => $account->currency_code,
            'frequency' => $data['frequency'],
            'due_day' => $data['due_day'],
            'due_month' => $data['due_month'] ?? null,
            'starts_on' => $startsOn->toDateString(),
            'next_run_on' => $startsOn->toDateString(),
            'remind_days_before' => $data['remind_days_before'] ?? 2,
            'auto_generate' => (bool) ($data['auto_generate'] ?? true),
            'is_active' => true,
        ]);

        return redirect()->route('bills.index')->with('status', __('bills.saved'));
    }

    public function update(Request $request, int $id)
    {
        $rule = RecurringRule::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'auto_generate' => ['nullable', 'boolean'],
        ]);

        $rule->update([
            'title' => $data['title'],
            'amount_minor' => Money::toMinor($data['amount'], Currency::unitOf($rule->currency_code)),
            'remind_days_before' => $data['remind_days_before'] ?? $rule->remind_days_before,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'auto_generate' => (bool) ($data['auto_generate'] ?? false),
        ]);

        return redirect()->route('bills.index')->with('status', __('bills.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        $rule = RecurringRule::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $rule->delete();

        return redirect()->route('bills.index')->with('status', __('bills.deleted'));
    }
}
