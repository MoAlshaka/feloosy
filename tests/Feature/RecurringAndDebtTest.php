<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\RecurringRule;
use App\Services\DebtService;
use App\Services\GoalService;
use App\Services\RecurringService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringAndDebtTest extends TestCase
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

    private function bill(string $dueOn, int $amount = 35000, string $frequency = 'monthly'): RecurringRule
    {
        return RecurringRule::create([
            'user_id' => $this->user->id,
            'account_id' => $this->cash->id,
            'category_id' => $this->categories['Bills']->id,
            'type' => 'expense',
            'title' => 'Internet',
            'amount_minor' => $amount,
            'currency_code' => 'EGP',
            'frequency' => $frequency,
            'due_day' => (int) CarbonImmutable::parse($dueOn)->format('j'),
            'starts_on' => $dueOn,
            'next_run_on' => $dueOn,
            'remind_days_before' => 2,
            'auto_generate' => true,
            'is_active' => true,
        ]);
    }

    public function test_a_due_bill_creates_one_entry_and_never_two(): void
    {
        $rule = $this->bill('2026-03-05');
        $service = app(RecurringService::class);

        $first = $service->runDue($this->user, CarbonImmutable::parse('2026-03-05'));
        $this->assertSame(1, $first['generated']);

        $second = $service->runDue($this->user, CarbonImmutable::parse('2026-03-05'));
        $this->assertSame(0, $second['generated']);

        $this->assertSame(1, $this->user->transactions()->count());

        $rule->refresh();
        $this->assertSame('2026-04-05', $rule->next_run_on->toDateString());
        $this->assertSame('2026-03-05', $rule->last_generated_on->toDateString());
    }

    public function test_missed_months_are_caught_up_once_each(): void
    {
        $this->bill('2026-01-05');

        $result = app(RecurringService::class)->runDue($this->user, CarbonImmutable::parse('2026-03-10'));

        $this->assertSame(3, $result['generated']);
        $this->assertSame(
            ['2026-01', '2026-02', '2026-03'],
            $this->user->transactions()->orderBy('occurred_on')->pluck('recurring_period')->all(),
        );
    }

    public function test_an_inactive_bill_generates_nothing(): void
    {
        $rule = $this->bill('2026-03-05');
        $rule->update(['is_active' => false]);

        $result = app(RecurringService::class)->runDue($this->user, CarbonImmutable::parse('2026-03-05'));

        $this->assertSame(0, $result['generated']);
    }

    public function test_the_month_end_does_not_break_a_31st_bill(): void
    {
        $rule = $this->bill('2026-01-31');
        $service = app(RecurringService::class);

        $service->runDue($this->user, CarbonImmutable::parse('2026-01-31'));
        $rule->refresh();

        $this->assertSame('2026-02-28', $rule->next_run_on->toDateString());
    }

    public function test_installments_add_up_to_the_total_exactly(): void
    {
        $debt = app(DebtService::class)->create($this->user, [
            'direction' => 'owed_by_me',
            'counterparty' => 'Shop',
            'total' => '10000',
            'currency_code' => 'EGP',
            'installments_count' => 3,
            'first_due_date' => '2026-03-01',
        ]);

        $this->assertCount(3, $debt->installments);
        $this->assertSame(1000000, (int) $debt->installments->sum('amount_minor'));
        $this->assertSame([333333, 333333, 333334], $debt->installments->pluck('amount_minor')->all());
        $this->assertSame(['2026-03-01', '2026-04-01', '2026-05-01'], $debt->installments->pluck('due_date')->map->format('Y-m-d')->all());
    }

    public function test_paying_an_installment_can_also_book_the_expense(): void
    {
        $debt = app(DebtService::class)->create($this->user, [
            'direction' => 'owed_by_me', 'counterparty' => 'Shop', 'total' => '600',
            'currency_code' => 'EGP', 'installments_count' => 2, 'first_due_date' => '2026-03-01',
        ]);

        $installment = $debt->installments->first();
        app(DebtService::class)->pay($installment, true, $this->cash->id);

        $this->assertTrue($installment->refresh()->isPaid());
        $this->assertSame(1, $this->user->transactions()->count());
        $this->assertSame(30000, $this->user->transactions()->first()->amount_minor);
    }

    public function test_a_goal_reports_what_is_needed_each_month(): void
    {
        $goal = Goal::create([
            'user_id' => $this->user->id,
            'name' => 'Laptop',
            'target_minor' => 1_200_000,
            'target_date' => now()->addMonths(12)->toDateString(),
        ]);

        $goal->contributions()->create(['amount_minor' => 200_000, 'contributed_on' => now()->toDateString()]);

        $service = app(GoalService::class);
        $this->assertSame(200_000, $service->savedMinor($goal));
        $this->assertGreaterThan(70_000, $service->monthlyNeeded($goal));
        $this->assertLessThan(95_000, $service->monthlyNeeded($goal));
    }
}
