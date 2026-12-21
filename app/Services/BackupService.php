<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\User;
use App\Support\Money;

class BackupService
{
    /** Everything the user owns, as one JSON document they can keep. */
    public function build(User $user): array
    {
        $baseUnit = Currency::unitOf($user->base_currency);

        return [
            'app' => 'feloosy',
            'format_version' => 1,
            'generated_at' => now()->toIso8601String(),
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'base_currency' => $user->base_currency,
                'locale' => $user->locale,
            ],
            'exchange_rates' => $user->exchangeRates()->orderBy('currency_code')->get()->map(fn ($rate) => [
                'currency_code' => $rate->currency_code,
                'rate' => (string) $rate->rate,
                'effective_date' => $rate->effective_date->format('Y-m-d'),
            ])->all(),
            'accounts' => $user->accounts->map(fn ($account) => [
                'name' => $account->name,
                'type' => $account->type,
                'currency_code' => $account->currency_code,
                'opening_balance' => Money::fromMinor($account->opening_balance_minor, $account->unit()),
                'color' => $account->color,
                'icon' => $account->icon,
            ])->all(),
            'categories' => $user->categories->map(fn ($category) => [
                'name_ar' => $category->name_ar,
                'name_en' => $category->name_en,
                'type' => $category->type,
                'color' => $category->color,
                'icon' => $category->icon,
            ])->all(),
            'transactions' => $user->transactions()->with(['account', 'transferAccount', 'category'])->orderBy('occurred_on')->get()
                ->map(fn ($transaction) => [
                    'type' => $transaction->type,
                    'account' => $transaction->account?->name,
                    'transfer_account' => $transaction->transferAccount?->name,
                    'category' => $transaction->category?->name_en,
                    'amount' => Money::fromMinor($transaction->amount_minor, Currency::unitOf($transaction->currency_code)),
                    'currency_code' => $transaction->currency_code,
                    'fx_rate' => (string) $transaction->fx_rate,
                    'base_amount' => Money::fromMinor($transaction->base_amount_minor, $baseUnit),
                    'occurred_on' => $transaction->occurred_on->format('Y-m-d'),
                    'note' => $transaction->note,
                ])->all(),
            'budgets' => $user->budgets()->with('category')->get()->map(fn ($budget) => [
                'category' => $budget->category?->name_en,
                'month' => $budget->month->format('Y-m'),
                'amount' => Money::fromMinor($budget->amount_minor, $baseUnit),
                'alert_threshold' => $budget->alert_threshold,
            ])->all(),
            'goals' => $user->goals()->with('contributions')->get()->map(fn ($goal) => [
                'name' => $goal->name,
                'target' => Money::fromMinor($goal->target_minor, $baseUnit),
                'target_date' => $goal->target_date->format('Y-m-d'),
                'contributions' => $goal->contributions->map(fn ($contribution) => [
                    'amount' => Money::fromMinor($contribution->amount_minor, $baseUnit),
                    'contributed_on' => $contribution->contributed_on->format('Y-m-d'),
                    'note' => $contribution->note,
                ])->all(),
            ])->all(),
            'debts' => $user->debts()->with('installments')->get()->map(fn ($debt) => [
                'direction' => $debt->direction,
                'counterparty' => $debt->counterparty,
                'total' => Money::fromMinor($debt->total_minor, $debt->unit()),
                'currency_code' => $debt->currency_code,
                'starts_on' => $debt->starts_on->format('Y-m-d'),
                'installments' => $debt->installments->map(fn ($installment) => [
                    'sequence' => $installment->sequence,
                    'due_date' => $installment->due_date->format('Y-m-d'),
                    'amount' => Money::fromMinor($installment->amount_minor, $debt->unit()),
                    'paid_at' => $installment->paid_at?->toIso8601String(),
                ])->all(),
            ])->all(),
            'recurring_rules' => $user->recurringRules()->get()->map(fn ($rule) => [
                'title' => $rule->title,
                'type' => $rule->type,
                'amount' => Money::fromMinor($rule->amount_minor, Currency::unitOf($rule->currency_code)),
                'currency_code' => $rule->currency_code,
                'frequency' => $rule->frequency,
                'due_day' => $rule->due_day,
                'next_run_on' => $rule->next_run_on->format('Y-m-d'),
                'is_active' => $rule->is_active,
            ])->all(),
        ];
    }
}
