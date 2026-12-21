<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\RecurringRule;
use App\Models\User;
use App\Services\DebtService;
use App\Services\OnboardingService;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function __construct(
        private readonly OnboardingService $onboarding,
        private readonly TransactionService $transactions,
        private readonly DebtService $debts,
    ) {}

    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@feloosy.test'],
            [
                'name' => 'مسؤول النظام',
                'password' => 'password',
                'is_admin' => true,
                'plan' => 'business',
                'status' => 'active',
                'base_currency' => 'EGP',
                'locale' => 'ar',
            ],
        );
        $this->onboarding->bootstrap($admin);

        $user = User::updateOrCreate(
            ['email' => 'demo@feloosy.test'],
            [
                'name' => 'محمد الشكعة',
                'password' => 'password',
                'is_admin' => false,
                'plan' => 'pro',
                'status' => 'active',
                'base_currency' => 'EGP',
                'locale' => 'ar',
                'daily_nudge_enabled' => true,
                'daily_nudge_time' => '21:00',
                'remind_before_days' => 2,
                'last_active_at' => now(),
            ],
        );

        $this->onboarding->bootstrap($user);

        if ($user->transactions()->exists()) {
            return;
        }

        $this->rates($user);
        [$cash, $bank, $wallet, $usd] = $this->accounts($user);
        $categories = $user->categories->keyBy(fn (Category $category) => $category->name_en);

        $this->history($user, $cash, $bank, $wallet, $usd, $categories);
        $this->budgets($user, $categories);
        $this->goals($user);
        $this->debts($user);
        $this->bills($user, $bank, $categories);
    }

    private function rates(User $user): void
    {
        $rates = [
            ['USD', '48.50000000', now()->subMonths(3)->toDateString()],
            ['USD', '49.15000000', now()->subMonth()->toDateString()],
            ['EUR', '52.30000000', now()->subMonths(3)->toDateString()],
            ['SAR', '12.90000000', now()->subMonths(3)->toDateString()],
            ['AED', '13.20000000', now()->subMonths(3)->toDateString()],
        ];

        foreach ($rates as [$code, $rate, $date]) {
            ExchangeRate::updateOrCreate(
                ['user_id' => $user->id, 'currency_code' => $code, 'effective_date' => $date],
                ['rate' => $rate],
            );
        }
    }

    private function accounts(User $user): array
    {
        // Onboarding already created one cash account; give it the demo balance
        // instead of adding a second one with the same name.
        $cash = $user->accounts()->firstOrNew([]);
        $cash->fill([
            'user_id' => $user->id,
            'name' => 'كاش',
            'type' => 'cash',
            'currency_code' => 'EGP',
            'opening_balance_minor' => 250_000,
            'color' => '#2DD4BF',
            'icon' => 'wallet',
            'sort_order' => 1,
        ])->save();

        $bank = Account::create([
            'user_id' => $user->id,
            'name' => 'بنك مصر',
            'type' => 'bank',
            'currency_code' => 'EGP',
            'opening_balance_minor' => 1_450_000,
            'color' => '#60A5FA',
            'icon' => 'bank',
            'sort_order' => 2,
        ]);

        $wallet = Account::create([
            'user_id' => $user->id,
            'name' => 'فودافون كاش',
            'type' => 'wallet',
            'currency_code' => 'EGP',
            'opening_balance_minor' => 87_500,
            'color' => '#C084FC',
            'icon' => 'wallet',
            'sort_order' => 3,
        ]);

        $usd = Account::create([
            'user_id' => $user->id,
            'name' => 'دولار - Payoneer',
            'type' => 'bank',
            'currency_code' => 'USD',
            'opening_balance_minor' => 32_000,
            'color' => '#F0B45A',
            'icon' => 'bank',
            'sort_order' => 4,
        ]);

        return [$cash, $bank, $wallet, $usd];
    }

    private function history(User $user, Account $cash, Account $bank, Account $wallet, Account $usd, $categories): void
    {
        $entry = function (array $data) use ($user) {
            $this->transactions->create($user, $data);
        };

        for ($monthOffset = 2; $monthOffset >= 0; $monthOffset--) {
            $month = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow($monthOffset);

            $entry([
                'type' => 'income',
                'account_id' => $bank->id,
                'category_id' => $categories['Salary']->id,
                'amount' => '18500.00',
                'occurred_on' => $month->copy()->day(1)->toDateString(),
                'note' => 'راتب الشهر',
            ]);

            $entry([
                'type' => 'expense',
                'account_id' => $bank->id,
                'category_id' => $categories['Housing']->id,
                'amount' => '5000.00',
                'occurred_on' => $month->copy()->day(2)->toDateString(),
                'note' => 'إيجار الشقة',
            ]);

            $entry([
                'type' => 'expense',
                'account_id' => $bank->id,
                'category_id' => $categories['Bills']->id,
                'amount' => '350.00',
                'occurred_on' => $month->copy()->day(5)->toDateString(),
                'note' => 'نت البيت',
            ]);

            $entry([
                'type' => 'expense',
                'account_id' => $wallet->id,
                'category_id' => $categories['Bills']->id,
                'amount' => '220.00',
                'occurred_on' => $month->copy()->day(10)->toDateString(),
                'note' => 'شحن الموبايل',
            ]);

            $groceries = [
                ['420.00', 3, 'سوبر ماركت'],
                ['265.50', 7, 'خضار وفاكهة'],
                ['580.75', 12, 'سوبر ماركت'],
                ['198.00', 18, 'بقالة'],
                ['310.40', 24, 'لحمة وفراخ'],
            ];
            foreach ($groceries as [$amount, $day, $note]) {
                $entry([
                    'type' => 'expense',
                    'account_id' => $day % 2 === 0 ? $bank->id : $cash->id,
                    'category_id' => $categories['Food']->id,
                    'amount' => $amount,
                    'occurred_on' => $month->copy()->day(min($day, $month->daysInMonth))->toDateString(),
                    'note' => $note,
                ]);
            }

            foreach ([4, 9, 15, 21, 27] as $index => $day) {
                $entry([
                    'type' => 'expense',
                    'account_id' => $wallet->id,
                    'category_id' => $categories['Transport']->id,
                    'amount' => [45, 60, 38, 72, 55][$index].'.00',
                    'occurred_on' => $month->copy()->day(min($day, $month->daysInMonth))->toDateString(),
                    'note' => 'مواصلات',
                ]);
            }

            foreach ([6, 11, 17, 23, 28] as $index => $day) {
                $entry([
                    'type' => 'expense',
                    'account_id' => $cash->id,
                    'category_id' => $categories['Food']->id,
                    'amount' => [35, 42, 30, 55, 48][$index].'.00',
                    'occurred_on' => $month->copy()->day(min($day, $month->daysInMonth))->toDateString(),
                    'note' => 'قهوة',
                ]);
            }

            if ($monthOffset === 1) {
                $entry([
                    'type' => 'income',
                    'account_id' => $usd->id,
                    'category_id' => $categories['Freelance']->id,
                    'amount' => '450.00',
                    'occurred_on' => $month->copy()->day(14)->toDateString(),
                    'note' => 'مشروع تصميم',
                ]);

                $entry([
                    'type' => 'expense',
                    'account_id' => $usd->id,
                    'category_id' => $categories['Bills']->id,
                    'amount' => '29.00',
                    'occurred_on' => $month->copy()->day(15)->toDateString(),
                    'note' => 'استضافة السيرفر',
                ]);
            }

            if ($monthOffset === 0) {
                $entry([
                    'type' => 'expense',
                    'account_id' => $bank->id,
                    'category_id' => $categories['Health']->id,
                    'amount' => '450.00',
                    'occurred_on' => $month->copy()->day(8)->toDateString(),
                    'note' => 'دكتور أسنان',
                ]);

                $entry([
                    'type' => 'expense',
                    'account_id' => $cash->id,
                    'category_id' => $categories['Entertainment']->id,
                    'amount' => '260.00',
                    'occurred_on' => $month->copy()->day(13)->toDateString(),
                    'note' => 'سينما',
                ]);

                $entry([
                    'type' => 'transfer',
                    'account_id' => $bank->id,
                    'transfer_account_id' => $wallet->id,
                    'amount' => '1000.00',
                    'occurred_on' => $month->copy()->day(3)->toDateString(),
                    'note' => 'تحويل للمحفظة',
                ]);

                $entry([
                    'type' => 'transfer',
                    'account_id' => $bank->id,
                    'transfer_account_id' => $cash->id,
                    'amount' => '1500.00',
                    'occurred_on' => $month->copy()->day(4)->toDateString(),
                    'note' => 'كاش للشهر',
                ]);
            }
        }
    }

    private function budgets(User $user, $categories): void
    {
        $month = CarbonImmutable::now()->startOfMonth()->toDateString();
        $limits = [
            'Food' => ['4000.00', 80],
            'Transport' => ['1200.00', 75],
            'Bills' => ['1500.00', 90],
            'Entertainment' => ['800.00', 70],
        ];

        foreach ($limits as $name => [$amount, $threshold]) {
            Budget::create([
                'user_id' => $user->id,
                'category_id' => $categories[$name]->id,
                'month' => $month,
                'amount_minor' => (int) round(((float) $amount) * 100),
                'alert_threshold' => $threshold,
            ]);
        }
    }

    private function goals(User $user): void
    {
        $laptop = Goal::create([
            'user_id' => $user->id,
            'name' => 'لابتوب جديد',
            'target_minor' => 3_500_000,
            'target_date' => now()->addMonths(8)->toDateString(),
            'color' => '#2DD4BF',
            'note' => 'MacBook Air',
        ]);

        GoalContribution::create(['goal_id' => $laptop->id, 'amount_minor' => 400_000, 'contributed_on' => now()->subMonths(2)->toDateString()]);
        GoalContribution::create(['goal_id' => $laptop->id, 'amount_minor' => 250_000, 'contributed_on' => now()->subMonth()->toDateString()]);

        $trip = Goal::create([
            'user_id' => $user->id,
            'name' => 'رحلة تركيا',
            'target_minor' => 2_000_000,
            'target_date' => now()->addMonths(5)->toDateString(),
            'color' => '#F0B45A',
            'note' => 'إسطنبول - 5 أيام',
        ]);

        GoalContribution::create(['goal_id' => $trip->id, 'amount_minor' => 300_000, 'contributed_on' => now()->subMonth()->toDateString()]);
    }

    private function debts(User $user): void
    {
        $this->debts->create($user, [
            'direction' => 'owed_by_me',
            'counterparty' => 'معرض الأجهزة',
            'total' => '12000',
            'currency_code' => 'EGP',
            'installments_count' => 6,
            'first_due_date' => now()->subMonths(2)->startOfMonth()->addDays(9)->toDateString(),
            'note' => 'تلاجة وبوتاجاز',
        ]);

        $this->debts->create($user, [
            'direction' => 'owed_to_me',
            'counterparty' => 'أحمد',
            'total' => '3000',
            'currency_code' => 'EGP',
            'installments_count' => 3,
            'first_due_date' => now()->addDays(5)->toDateString(),
            'note' => 'سلفة',
        ]);
    }

    private function bills(User $user, Account $bank, $categories): void
    {
        RecurringRule::create([
            'user_id' => $user->id,
            'account_id' => $bank->id,
            'category_id' => $categories['Salary']->id,
            'type' => 'income',
            'title' => 'الراتب',
            'amount_minor' => 1_850_000,
            'currency_code' => 'EGP',
            'frequency' => 'monthly',
            'due_day' => 1,
            'starts_on' => now()->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'next_run_on' => now()->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'remind_days_before' => 1,
            'auto_generate' => true,
            'is_active' => true,
        ]);

        RecurringRule::create([
            'user_id' => $user->id,
            'account_id' => $bank->id,
            'category_id' => $categories['Housing']->id,
            'type' => 'expense',
            'title' => 'إيجار الشقة',
            'amount_minor' => 500_000,
            'currency_code' => 'EGP',
            'frequency' => 'monthly',
            'due_day' => 2,
            'starts_on' => now()->addMonthNoOverflow()->startOfMonth()->addDays(1)->toDateString(),
            'next_run_on' => now()->addMonthNoOverflow()->startOfMonth()->addDays(1)->toDateString(),
            'remind_days_before' => 3,
            'auto_generate' => true,
            'is_active' => true,
        ]);

        RecurringRule::create([
            'user_id' => $user->id,
            'account_id' => $bank->id,
            'category_id' => $categories['Bills']->id,
            'type' => 'expense',
            'title' => 'نت البيت',
            'amount_minor' => 35_000,
            'currency_code' => 'EGP',
            'frequency' => 'monthly',
            'due_day' => 5,
            'starts_on' => now()->addDays(3)->toDateString(),
            'next_run_on' => now()->addDays(3)->toDateString(),
            'remind_days_before' => 2,
            'auto_generate' => true,
            'is_active' => true,
        ]);
    }
}
