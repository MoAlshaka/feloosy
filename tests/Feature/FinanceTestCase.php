<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Services\OnboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class FinanceTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Account $cash;
    protected Account $bank;
    /** @var array<string, Category> */
    protected array $categories = [];

    protected function setUp(): void
    {
        parent::setUp();

        app(OnboardingService::class)->bootstrap($this->makeUser());
    }

    protected function makeUser(array $attributes = []): User
    {
        $user = User::create(array_merge([
            'name' => 'Mo',
            'email' => 'mo@example.test',
            'password' => 'secret-pass',
            'base_currency' => 'EGP',
            'locale' => 'ar',
        ], $attributes));

        app(OnboardingService::class)->bootstrap($user);

        $this->user = $user;
        $this->categories = $user->categories->keyBy('name_en')->all();
        $this->cash = $user->accounts()->firstOrFail();

        $this->bank = Account::create([
            'user_id' => $user->id,
            'name' => 'Bank',
            'type' => 'bank',
            'currency_code' => 'EGP',
            'opening_balance_minor' => 0,
            'color' => '#60A5FA',
            'icon' => 'bank',
        ]);

        return $user;
    }

    protected function category(string $name): Category
    {
        return $this->categories[$name];
    }
}
