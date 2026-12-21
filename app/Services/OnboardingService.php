<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;

class OnboardingService
{
    /** Arabic-first defaults, so the app is usable the minute an account exists. */
    public const EXPENSE_CATEGORIES = [
        ['طعام', 'Food', '#F97316', 'food'],
        ['مواصلات', 'Transport', '#38BDF8', 'car'],
        ['فواتير', 'Bills', '#A78BFA', 'bolt'],
        ['سكن', 'Housing', '#F472B6', 'home'],
        ['صحة', 'Health', '#34D399', 'heart'],
        ['ترفيه', 'Entertainment', '#FBBF24', 'sparkles'],
        ['تعليم', 'Education', '#60A5FA', 'book'],
        ['تسوق', 'Shopping', '#FB7185', 'bag'],
        ['أخرى', 'Other', '#94A3B8', 'tag'],
    ];

    public const INCOME_CATEGORIES = [
        ['راتب', 'Salary', '#2DD4BF', 'briefcase'],
        ['عمل حر', 'Freelance', '#22D3EE', 'laptop'],
        ['هدية', 'Gift', '#C084FC', 'gift'],
        ['أخرى', 'Other income', '#94A3B8', 'tag'],
    ];

    public function bootstrap(User $user): void
    {
        if ($user->categories()->exists()) {
            return;
        }

        $order = 0;
        foreach (self::EXPENSE_CATEGORIES as [$ar, $en, $color, $icon]) {
            Category::create([
                'user_id' => $user->id,
                'name_ar' => $ar,
                'name_en' => $en,
                'type' => 'expense',
                'color' => $color,
                'icon' => $icon,
                'is_default' => true,
                'sort_order' => $order++,
            ]);
        }

        foreach (self::INCOME_CATEGORIES as [$ar, $en, $color, $icon]) {
            Category::create([
                'user_id' => $user->id,
                'name_ar' => $ar,
                'name_en' => $en,
                'type' => 'income',
                'color' => $color,
                'icon' => $icon,
                'is_default' => true,
                'sort_order' => $order++,
            ]);
        }

        if (! $user->accounts()->exists()) {
            Account::create([
                'user_id' => $user->id,
                'name' => $user->locale === 'en' ? 'Cash' : 'كاش',
                'type' => 'cash',
                'currency_code' => $user->base_currency,
                'color' => '#2DD4BF',
                'icon' => 'wallet',
            ]);
        }
    }
}
