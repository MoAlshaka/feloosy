<?php

namespace Tests\Feature;

use App\Exceptions\MissingExchangeRateException;
use App\Models\ExchangeRate;
use App\Models\Transaction;
use App\Services\AccountService;
use App\Services\FxService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyConversionTest extends TestCase
{
    use RefreshDatabase;

    private function setupUser(): void
    {
        $this->user = \App\Models\User::create([
            'name' => 'Mo',
            'email' => 'mo@example.test',
            'password' => 'secret-pass',
            'base_currency' => 'EGP',
        ]);
        app(\App\Services\OnboardingService::class)->bootstrap($this->user);
        $this->categories = $this->user->categories->keyBy('name_en');
        $this->cash = $this->user->accounts()->first();
        $this->usd = \App\Models\Account::create([
            'user_id' => $this->user->id,
            'name' => 'USD',
            'type' => 'bank',
            'currency_code' => 'USD',
        ]);
    }

    public function test_the_rate_for_the_transaction_date_is_used_and_stored(): void
    {
        $this->setupUser();

        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '48.00', 'effective_date' => '2026-01-01']);
        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '50.00', 'effective_date' => '2026-02-01']);

        $transaction = app(TransactionService::class)->create($this->user, [
            'type' => 'income',
            'account_id' => $this->usd->id,
            'category_id' => $this->categories['Freelance']->id,
            'amount' => '100.00',
            'occurred_on' => '2026-01-15',
        ]);

        $this->assertSame('48.00000000', (string) $transaction->fx_rate);
        $this->assertSame(480000, $transaction->base_amount_minor);
        $this->assertSame(10000, $transaction->amount_minor);
        $this->assertSame('USD', $transaction->currency_code);

        $fx = app(FxService::class);
        $this->assertSame('50.00000000', $fx->rate($this->user, 'USD', now()->parse('2026-02-10')));
        $this->assertSame('1', $fx->rate($this->user, 'EGP', now()->parse('2026-02-10')));
    }

    public function test_editing_a_rate_never_rewrites_past_entries(): void
    {
        $this->setupUser();

        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '48.00', 'effective_date' => '2026-01-01']);

        $transaction = app(TransactionService::class)->create($this->user, [
            'type' => 'expense',
            'account_id' => $this->usd->id,
            'category_id' => $this->categories['Bills']->id,
            'amount' => '10.00',
            'occurred_on' => '2026-01-20',
        ]);

        // The user corrects the rate afterwards.
        ExchangeRate::where('currency_code', 'USD')->update(['rate' => '55.00']);

        $this->assertSame(48000, $transaction->refresh()->base_amount_minor);

        // A new entry on the same day uses the corrected rate.
        $newer = app(TransactionService::class)->create($this->user, [
            'type' => 'expense',
            'account_id' => $this->usd->id,
            'category_id' => $this->categories['Bills']->id,
            'amount' => '10.00',
            'occurred_on' => '2026-01-20',
        ]);

        $this->assertSame(55000, $newer->base_amount_minor);
    }

    public function test_a_missing_rate_is_reported_not_guessed(): void
    {
        $this->setupUser();

        $this->expectException(MissingExchangeRateException::class);

        app(TransactionService::class)->create($this->user, [
            'type' => 'expense',
            'account_id' => $this->usd->id,
            'category_id' => $this->categories['Bills']->id,
            'amount' => '10.00',
            'occurred_on' => '2026-01-20',
        ]);
    }

    public function test_account_balance_is_in_its_own_currency(): void
    {
        $this->setupUser();
        ExchangeRate::create(['user_id' => $this->user->id, 'currency_code' => 'USD', 'rate' => '48.00', 'effective_date' => '2026-01-01']);

        $service = app(TransactionService::class);
        $service->create($this->user, [
            'type' => 'income', 'account_id' => $this->usd->id, 'category_id' => $this->categories['Freelance']->id,
            'amount' => '250.00', 'occurred_on' => '2026-01-05',
        ]);
        $service->create($this->user, [
            'type' => 'expense', 'account_id' => $this->usd->id, 'category_id' => $this->categories['Bills']->id,
            'amount' => '50.00', 'occurred_on' => '2026-01-06',
        ]);

        $this->assertSame(20000, app(AccountService::class)->balanceMinor($this->usd->refresh()));
    }
}
