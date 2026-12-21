<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ExchangeRate;
use App\Services\AccountService;
use App\Services\ReportService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferAndReportsTest extends TestCase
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
        $this->bank = Account::create([
            'user_id' => $this->user->id, 'name' => 'Bank', 'type' => 'bank', 'currency_code' => 'EGP',
        ]);
    }

    public function test_a_transfer_moves_money_without_touching_income_or_expense(): void
    {
        $service = app(TransactionService::class);

        $service->create($this->user, [
            'type' => 'income', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Salary']->id,
            'amount' => '5000.00', 'occurred_on' => '2026-03-01',
        ]);

        $service->create($this->user, [
            'type' => 'transfer', 'account_id' => $this->bank->id, 'transfer_account_id' => $this->cash->id,
            'amount' => '1200.00', 'occurred_on' => '2026-03-02',
        ]);

        $balances = app(AccountService::class)->balancesFor($this->user->fresh());

        $this->assertSame(380000, $balances[$this->bank->id]);
        $this->assertSame(120000, $balances[$this->cash->id]);

        $summary = app(ReportService::class)->summary($this->user, '2026-03-01', '2026-03-31');
        $this->assertSame(500000, $summary['income_minor']);
        $this->assertSame(0, $summary['expense_minor']);
        $this->assertSame(500000, $summary['net_minor']);
    }

    public function test_a_cross_currency_transfer_credits_the_target_in_its_own_currency(): void
    {
        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '50.00', 'effective_date' => '2026-01-01']);

        $usd = Account::create([
            'user_id' => $this->user->id, 'name' => 'USD', 'type' => 'bank', 'currency_code' => 'USD',
        ]);

        app(TransactionService::class)->create($this->user, [
            'type' => 'income', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Salary']->id,
            'amount' => '5000.00', 'occurred_on' => '2026-03-01',
        ]);

        $transfer = app(TransactionService::class)->create($this->user, [
            'type' => 'transfer', 'account_id' => $this->bank->id, 'transfer_account_id' => $usd->id,
            'amount' => '500.00', 'occurred_on' => '2026-03-02',
        ]);

        // 500 EGP at 50 EGP per USD = 10 USD
        $this->assertSame(1000, $transfer->transfer_amount_minor);
        $this->assertSame('USD', $transfer->transfer_currency_code);
        $this->assertSame(1000, app(AccountService::class)->balanceMinor($usd->refresh()));
        $this->assertSame(450000, app(AccountService::class)->balanceMinor($this->bank->refresh()));
    }

    public function test_an_explicit_received_amount_wins_over_the_computed_one(): void
    {
        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '50.00', 'effective_date' => '2026-01-01']);
        $usd = Account::create(['user_id' => $this->user->id, 'name' => 'USD', 'type' => 'bank', 'currency_code' => 'USD']);

        $transfer = app(TransactionService::class)->create($this->user, [
            'type' => 'transfer', 'account_id' => $this->bank->id, 'transfer_account_id' => $usd->id,
            'amount' => '500.00', 'transfer_amount' => '9.70', 'occurred_on' => '2026-03-02',
        ]);

        $this->assertSame(970, $transfer->transfer_amount_minor);
    }

    public function test_a_transfer_to_the_same_account_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(TransactionService::class)->create($this->user, [
            'type' => 'transfer', 'account_id' => $this->bank->id, 'transfer_account_id' => $this->bank->id,
            'amount' => '10.00', 'occurred_on' => '2026-03-02',
        ]);
    }

    public function test_a_category_of_the_wrong_type_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        app(TransactionService::class)->create($this->user, [
            'type' => 'expense', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Salary']->id,
            'amount' => '10.00', 'occurred_on' => '2026-03-02',
        ]);
    }

    public function test_the_same_client_uuid_is_only_booked_once(): void
    {
        $service = app(TransactionService::class);
        $payload = [
            'type' => 'expense', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Food']->id,
            'amount' => '75.00', 'occurred_on' => '2026-03-03', 'client_uuid' => 'abc-123',
        ];

        $first = $service->create($this->user, $payload);
        $second = $service->create($this->user, $payload);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, $this->user->transactions()->count());
    }

    public function test_updating_an_entry_replaces_it_and_keeps_the_balance_right(): void
    {
        $service = app(TransactionService::class);
        $transaction = $service->create($this->user, [
            'type' => 'expense', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Food']->id,
            'amount' => '100.00', 'occurred_on' => '2026-03-03',
        ]);

        $service->update($this->user, $transaction, [
            'type' => 'expense', 'account_id' => $this->bank->id, 'category_id' => $this->categories['Food']->id,
            'amount' => '40.00', 'occurred_on' => '2026-03-03',
        ]);

        $this->assertSame(1, $this->user->transactions()->count());
        $this->assertSame(-4000, app(AccountService::class)->balanceMinor($this->bank->refresh()));
    }
}
