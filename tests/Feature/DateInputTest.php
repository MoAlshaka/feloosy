<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Dates are written dd/mm/yyyy in the interface. These tests pin the reading:
 * 05/12/2026 is 5 December, and a date that does not exist is refused instead
 * of being stored as something else.
 */
class DateInputTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass',
            'base_currency' => 'EGP', 'locale' => 'ar',
        ]);
        app(\App\Services\OnboardingService::class)->bootstrap($this->user);

        $this->account = Account::where('user_id', $this->user->id)->firstOrFail();
    }

    public function test_a_typed_dd_mm_yyyy_date_is_read_day_first(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'account_id' => $this->account->id,
            'amount' => '10.00',
            'occurred_on' => '05/12/2026',
        ])->assertRedirect('/transactions');

        $this->assertSame('2026-12-05', Transaction::firstOrFail()->occurred_on->toDateString());
    }

    public function test_the_form_shows_and_accepts_dd_mm_yyyy(): void
    {
        $this->actingAs($this->user)->get('/transactions/create')
            ->assertOk()
            ->assertSee('data-date', false)
            ->assertDontSee('type="date"', false);
    }

    public function test_an_impossible_date_is_rejected_not_moved(): void
    {
        $this->actingAs($this->user)->post('/transactions', [
            'type' => 'expense',
            'account_id' => $this->account->id,
            'amount' => '10.00',
            'occurred_on' => '31/02/2026',
        ])->assertSessionHasErrors('occurred_on');

        $this->assertSame(0, Transaction::count());
    }

    public function test_the_api_accepts_a_typed_date_too(): void
    {
        $token = $this->user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/transactions', [
                'type' => 'expense',
                'account_id' => $this->account->id,
                'amount' => '10.00',
                'occurred_on' => '05/12/2026',
            ])
            ->assertCreated();

        $this->assertSame('2026-12-05', Transaction::firstOrFail()->occurred_on->toDateString());
    }
}
