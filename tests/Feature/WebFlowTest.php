<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Mo', 'email' => 'mo@example.test', 'password' => 'secret-pass',
            'base_currency' => 'EGP', 'locale' => 'ar',
        ]);
        app(\App\Services\OnboardingService::class)->bootstrap($this->user);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee(__('auth.login'));
    }

    public function test_login_and_logout_work(): void
    {
        $this->post('/login', ['email' => 'mo@example.test', 'password' => 'secret-pass'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_registration_creates_the_default_categories_and_account(): void
    {
        $this->post('/register', [
            'name' => 'New person',
            'email' => 'new@example.test',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertGreaterThan(10, $user->categories()->count());
        $this->assertSame(1, $user->accounts()->count());
    }

    public function test_the_main_pages_render(): void
    {
        $this->actingAs($this->user);

        foreach (['/dashboard', '/transactions', '/transactions/create', '/accounts', '/categories', '/budgets', '/goals', '/debts', '/bills', '/reports', '/settings', '/notifications'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_a_transaction_can_be_added_from_the_web_form(): void
    {
        $this->actingAs($this->user);
        $account = $this->user->accounts()->first();
        $category = $this->user->categories()->where('name_en', 'Food')->first();

        $this->post('/transactions', [
            'type' => 'expense',
            'account_id' => $account->id,
            'category_id' => $category->id,
            'amount' => '125.50',
            'occurred_on' => now()->toDateString(),
            'note' => 'غدا',
        ])->assertRedirect('/transactions');

        $transaction = Transaction::first();
        $this->assertSame(12550, $transaction->amount_minor);
        $this->assertSame(12550, $transaction->base_amount_minor);
        $this->assertSame('غدا', $transaction->note);
    }

    public function test_a_transfer_can_be_made_from_the_accounts_screen(): void
    {
        $this->actingAs($this->user);
        $cash = $this->user->accounts()->first();
        $bank = Account::create(['user_id' => $this->user->id, 'name' => 'Bank', 'type' => 'bank', 'currency_code' => 'EGP']);

        $this->post('/accounts/transfer', [
            'account_id' => $bank->id,
            'transfer_account_id' => $cash->id,
            'amount' => '300',
            'occurred_on' => now()->toDateString(),
        ])->assertRedirect('/accounts');

        $this->assertSame(1, Transaction::where('type', 'transfer')->count());
    }

    public function test_a_budget_can_be_created(): void
    {
        $this->actingAs($this->user);
        $category = $this->user->categories()->where('name_en', 'Food')->first();

        $this->post('/budgets', [
            'category_id' => $category->id,
            'month' => now()->format('Y-m'),
            'amount' => '2500',
            'alert_threshold' => 80,
        ])->assertRedirect();

        $this->assertSame(250000, Budget::first()->amount_minor);
    }

    public function test_a_debt_with_installments_can_be_created_and_paid(): void
    {
        $this->actingAs($this->user);

        $this->post('/debts', [
            'direction' => 'owed_by_me',
            'counterparty' => 'Shop',
            'total' => '900',
            'currency_code' => 'EGP',
            'installments_count' => 3,
            'first_due_date' => now()->toDateString(),
        ])->assertRedirect('/debts');

        $installment = \App\Models\Installment::first();
        $this->post('/debts/installments/'.$installment->id.'/pay')->assertRedirect();

        $this->assertNotNull($installment->refresh()->paid_at);
    }

    public function test_a_normal_user_gets_a_403_on_the_admin_panel(): void
    {
        $this->actingAs($this->user)->get('/admin')->assertForbidden();
    }

    public function test_an_admin_can_open_the_panel_and_change_a_plan(): void
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret-pass',
            'is_admin' => true, 'base_currency' => 'EGP',
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users/'.$this->user->id)->assertOk();

        $this->actingAs($admin)->put('/admin/users/'.$this->user->id, ['plan' => 'pro', 'status' => 'suspended'])
            ->assertRedirect();

        $this->assertSame('suspended', $this->user->refresh()->status);
    }

    public function test_a_suspended_user_cannot_use_the_app(): void
    {
        $this->user->update(['status' => 'suspended']);

        $this->actingAs($this->user)->get('/dashboard')->assertRedirect('/login');
    }
}
