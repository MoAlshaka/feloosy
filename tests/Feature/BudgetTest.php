<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Services\BudgetService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = \App\Models\User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass', 'base_currency' => 'EGP',
        ]);
        app(\App\Services\OnboardingService::class)->bootstrap($this->user);
        $this->categories = $this->user->categories->keyBy('name_en');
        $this->cash = $this->user->accounts()->first();
    }

    private function budget(string $category, string $amount, int $threshold = 80): Budget
    {
        return Budget::create([
            'user_id' => $this->user->id,
            'category_id' => $this->categories[$category]->id,
            'month' => now()->startOfMonth()->toDateString(),
            'amount_minor' => (int) round(((float) $amount) * 100),
            'alert_threshold' => $threshold,
        ]);
    }

    private function spend(string $category, string $amount, ?string $date = null): void
    {
        app(TransactionService::class)->create($this->user, [
            'type' => 'expense',
            'account_id' => $this->cash->id,
            'category_id' => $this->categories[$category]->id,
            'amount' => $amount,
            'occurred_on' => $date ?? now()->toDateString(),
        ]);
    }

    public function test_spending_and_remaining_are_derived_from_transactions(): void
    {
        $this->budget('Food', '1000');
        $this->spend('Food', '250.50');
        $this->spend('Food', '100');

        $rows = app(BudgetService::class)->rowsForMonth($this->user, now());

        $this->assertCount(1, $rows);
        $this->assertSame(35050, $rows[0]['spent_minor']);
        $this->assertSame(64950, $rows[0]['remaining_minor']);
        $this->assertSame(35.1, $rows[0]['percent']);
        $this->assertSame('ok', $rows[0]['state']);
    }

    public function test_the_alert_threshold_changes_the_state(): void
    {
        $this->budget('Food', '1000', 50);
        $this->spend('Food', '600');

        $rows = app(BudgetService::class)->rowsForMonth($this->user, now());
        $this->assertSame('warn', $rows[0]['state']);

        $this->spend('Food', '500');
        $rows = app(BudgetService::class)->rowsForMonth($this->user, now());
        $this->assertSame('over', $rows[0]['state']);
        $this->assertSame(-10000, $rows[0]['remaining_minor']);
    }

    public function test_spending_outside_the_month_does_not_count(): void
    {
        $this->budget('Food', '1000');
        $this->spend('Food', '300', now()->subMonthNoOverflow()->startOfMonth()->toDateString());

        $rows = app(BudgetService::class)->rowsForMonth($this->user, now());
        $this->assertSame(0, $rows[0]['spent_minor']);
    }

    public function test_income_does_not_count_against_a_budget(): void
    {
        $this->budget('Food', '1000');

        app(TransactionService::class)->create($this->user, [
            'type' => 'income',
            'account_id' => $this->cash->id,
            'category_id' => $this->categories['Salary']->id,
            'amount' => '5000',
            'occurred_on' => now()->toDateString(),
        ]);

        $rows = app(BudgetService::class)->rowsForMonth($this->user, now());
        $this->assertSame(0, $rows[0]['spent_minor']);
    }

    public function test_budgeted_plus_unbudgeted_equals_the_month_total(): void
    {
        $this->budget('Food', '1000');
        $this->spend('Food', '200');
        // Housing has no budget and is the biggest expense of the month.
        $this->spend('Housing', '5000');
        $this->spend('Transport', '150');

        $service = app(BudgetService::class);
        $totals = $service->totalForMonth($this->user, now());
        $unbudgeted = $service->unbudgetedForMonth($this->user, now());

        $this->assertSame(20000, $totals['spent_minor']);
        $this->assertSame(515000, $totals['unbudgeted_minor']);
        $this->assertSame(535000, $totals['month_spent_minor']);
        $this->assertSame(
            $totals['month_spent_minor'],
            $totals['spent_minor'] + $totals['unbudgeted_minor'],
        );
        $this->assertCount(2, $unbudgeted);
        $this->assertSame('Housing', $unbudgeted[0]['category']->name_en);
    }

    public function test_totals_add_up_across_budgets(): void
    {
        $this->budget('Food', '1000');
        $this->budget('Transport', '500');
        $this->spend('Food', '200');
        $this->spend('Transport', '100');

        $totals = app(BudgetService::class)->totalForMonth($this->user, now());

        $this->assertSame(150000, $totals['planned_minor']);
        $this->assertSame(30000, $totals['spent_minor']);
        $this->assertSame(120000, $totals['remaining_minor']);
        $this->assertSame(2, $totals['count']);
    }
}
