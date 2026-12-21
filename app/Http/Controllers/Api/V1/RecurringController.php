<?php

namespace App\Http\Controllers\Api\V1;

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
        $rules = $request->user()->recurringRules()->with(['account', 'category'])->orderBy('next_run_on')->get();

        return response()->json([
            'rules' => $rules->map(fn (RecurringRule $rule) => [
                'id' => $rule->id,
                'title' => $rule->title,
                'type' => $rule->type,
                'amount_minor' => $rule->amount_minor,
                'amount' => Money::fromMinor($rule->amount_minor, Currency::unitOf($rule->currency_code)),
                'currency_code' => $rule->currency_code,
                'frequency' => $rule->frequency,
                'due_day' => $rule->due_day,
                'next_run_on' => $rule->next_run_on->format('Y-m-d'),
                'remind_days_before' => $rule->remind_days_before,
                'auto_generate' => $rule->auto_generate,
                'is_active' => $rule->is_active,
                'account' => ['id' => $rule->account?->id, 'name' => $rule->account?->name],
                'category' => $rule->category ? ['id' => $rule->category->id, 'name' => $rule->category->label()] : null,
            ]),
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

        $rule = RecurringRule::create([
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

        return response()->json(['rule' => ['id' => $rule->id]], 201);
    }

    public function update(Request $request, RecurringRule $rule)
    {
        abort_if($rule->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:80'],
            'amount' => ['sometimes', 'numeric', 'gt:0'],
            'remind_days_before' => ['sometimes', 'integer', 'min:0', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
            'auto_generate' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['amount'])) {
            $data['amount_minor'] = Money::toMinor($data['amount'], Currency::unitOf($rule->currency_code));
            unset($data['amount']);
        }

        $rule->update($data);

        return response()->json(['rule' => ['id' => $rule->id]]);
    }

    public function destroy(Request $request, RecurringRule $rule)
    {
        abort_if($rule->user_id !== $request->user()->id, 404);
        $rule->delete();

        return response()->json(['message' => 'deleted']);
    }
}
