<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'is_admin', 'plan', 'status', 'base_currency', 'locale',
        'daily_nudge_enabled', 'daily_nudge_time', 'remind_before_days', 'last_active_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** Defaults that must exist on the instance right after create, not only in the database. */
    protected $attributes = [
        'is_admin' => false,
        'plan' => 'free',
        'status' => 'active',
        'base_currency' => 'EGP',
        'locale' => 'ar',
        'daily_nudge_enabled' => true,
        'daily_nudge_time' => '21:00',
        'remind_before_days' => 2,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'daily_nudge_enabled' => 'boolean',
            'remind_before_days' => 'integer',
            'last_active_at' => 'datetime',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class)->orderBy('sort_order')->orderBy('id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('sort_order')->orderBy('id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    public function exchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class);
    }

    public function pushDevices(): HasMany
    {
        return $this->hasMany(PushDevice::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function baseUnit(): int
    {
        return Currency::unitOf($this->base_currency);
    }
}
