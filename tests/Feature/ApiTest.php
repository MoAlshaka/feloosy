<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\OnboardingService;
use App\Services\TransactionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $user = User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass',
            'base_currency' => 'EGP', 'locale' => 'ar',
        ]);
        app(OnboardingService::class)->bootstrap($user);

        return $user;
    }

    public function test_registering_returns_a_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Mo',
            'email' => 'new@example.test',
            'password' => 'secret-pass',
            'device_name' => 'Pixel',
        ]);

        $response->assertCreated()->assertJsonStructure(['token', 'user' => ['id', 'email', 'base_currency']]);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_the_wrong_password_is_rejected(): void
    {
        $this->user();

        $this->postJson('/api/v1/login', ['email' => 'mo@example.test', 'password' => 'nope'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_the_api_requires_a_token(): void
    {
        $this->getJson('/api/v1/bootstrap')->assertUnauthorized();
    }

    public function test_bootstrap_returns_everything_the_app_needs(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/bootstrap');

        $response->assertOk()->assertJsonStructure([
            'user', 'accounts', 'categories', 'currencies', 'budgets', 'summary', 'templates', 'debt_totals',
        ]);
        $this->assertNotEmpty($response->json('accounts'));
        $this->assertSame('EGP', $response->json('user.base_currency'));
    }

    public function test_a_transaction_can_be_posted_and_is_idempotent_by_client_uuid(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $account = $user->accounts()->first();
        $category = $user->categories()->where('name_en', 'Food')->first();

        $payload = [
            'type' => 'expense',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '45.00',
            'occurred_on' => now()->toDateString(),
            'client_uuid' => 'uuid-1',
        ];

        $this->postJson('/api/v1/transactions', $payload)->assertCreated();
        $this->postJson('/api/v1/transactions', $payload)->assertCreated();

        $this->assertSame(1, Transaction::count());
        $this->assertSame(4500, Transaction::first()->amount_minor);
    }

    public function test_a_transfer_is_posted_through_the_accounts_endpoint(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $cash = $user->accounts()->first();
        $bank = Account::create(['user_id' => $user->id, 'name' => 'Bank', 'type' => 'bank', 'currency_code' => 'EGP']);

        $this->postJson('/api/v1/transfers', [
            'account_id' => $bank->id,
            'transfer_account_id' => $cash->id,
            'amount' => '200',
            'occurred_on' => now()->toDateString(),
        ])->assertCreated();

        $this->assertSame(1, Transaction::where('type', 'transfer')->count());
    }

    public function test_the_reports_endpoints_return_numbers(): void
    {
        $user = $this->user();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/reports/summary')->assertOk()->assertJsonStructure(['month', 'overview' => ['current', 'previous']]);
        $this->getJson('/api/v1/reports/categories')->assertOk()->assertJsonStructure(['expense', 'income']);
        $this->getJson('/api/v1/reports/yearly')->assertOk()->assertJsonStructure(['income_minor', 'expense_minor', 'months']);
    }

    public function test_the_api_answers_in_the_users_language(): void
    {
        $user = $this->user();
        $user->update(['locale' => 'ar']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/categories');
        $response->assertOk();

        $names = collect($response->json('categories'))->pluck('name')->all();
        $this->assertContains('طعام', $names);
        $this->assertNotContains('Food', $names);
    }

    public function test_a_user_cannot_read_another_users_transaction(): void
    {
        $owner = $this->user();
        $transaction = app(TransactionService::class)->create($owner, [
            'type' => 'expense',
            'account_id' => $owner->accounts()->first()->id,
            'category_id' => $owner->categories()->where('name_en', 'Food')->first()->id,
            'amount' => '10',
            'occurred_on' => now()->toDateString(),
        ]);

        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'secret-pass', 'base_currency' => 'EGP']);
        Sanctum::actingAs($other);

        $this->getJson('/api/v1/transactions/'.$transaction->id)->assertNotFound();
    }
}
