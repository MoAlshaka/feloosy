<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\PushLog;
use App\Models\RecurringRule;
use App\Services\AlertService;
use App\Services\TransactionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = \App\Models\User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass',
            'base_currency' => 'EGP', 'remind_before_days' => 3, 'daily_nudge_enabled' => false,
        ]);
        app(\App\Services\OnboardingService::class)->bootstrap($this->user);
        $this->categories = $this->user->categories->keyBy('name_en');
        $this->cash = $this->user->accounts()->first();
    }

    public function test_a_bill_inside_the_reminder_window_notifies_once(): void
    {
        RecurringRule::create([
            'user_id' => $this->user->id,
            'account_id' => $this->cash->id,
            'category_id' => $this->categories['Bills']->id,
            'type' => 'expense',
            'title' => 'Internet',
            'amount_minor' => 35000,
            'currency_code' => 'EGP',
            'frequency' => 'monthly',
            'due_day' => 5,
            'starts_on' => '2026-03-05',
            'next_run_on' => '2026-03-05',
            'remind_days_before' => 2,
            'is_active' => true,
            'auto_generate' => false,
        ]);

        $service = app(AlertService::class);
        $now = CarbonImmutable::parse('2026-03-04 10:00:00');

        $first = $service->run($this->user, $now);
        $second = $service->run($this->user, $now);

        $this->assertCount(1, $first);
        $this->assertCount(0, $second);
        $this->assertSame(1, $this->user->notifications()->count());
        $this->assertSame(1, PushLog::where('user_id', $this->user->id)->count());
    }

    public function test_a_budget_over_its_threshold_notifies_with_the_numbers(): void
    {
        Budget::create([
            'user_id' => $this->user->id,
            'category_id' => $this->categories['Food']->id,
            'month' => '2026-03-01',
            'amount_minor' => 100000,
            'alert_threshold' => 80,
        ]);

        app(TransactionService::class)->create($this->user, [
            'type' => 'expense', 'account_id' => $this->cash->id, 'category_id' => $this->categories['Food']->id,
            'amount' => '850', 'occurred_on' => '2026-03-10',
        ]);

        $alerts = app(AlertService::class)->run($this->user, CarbonImmutable::parse('2026-03-10 12:00:00'));

        $this->assertCount(1, $alerts);
        $this->assertSame('budget_warn', $alerts[0]['kind']);
        $this->assertStringContainsString('85', $alerts[0]['body']);
    }

    public function test_the_daily_nudge_only_fires_when_nothing_was_logged(): void
    {
        $this->user->update(['daily_nudge_enabled' => true, 'daily_nudge_time' => '21:00']);

        $service = app(AlertService::class);
        $evening = CarbonImmutable::parse('2026-03-10 21:30:00');

        $this->assertCount(1, $service->run($this->user, $evening));

        app(TransactionService::class)->create($this->user, [
            'type' => 'expense', 'account_id' => $this->cash->id, 'category_id' => $this->categories['Food']->id,
            'amount' => '40', 'occurred_on' => '2026-03-11',
        ]);

        $this->assertCount(0, $service->run($this->user, CarbonImmutable::parse('2026-03-11 21:30:00')));
    }
}
