<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const TYPES = ['cash', 'bank', 'wallet'];

    protected $fillable = [
        'user_id', 'name', 'type', 'currency_code', 'opening_balance_minor',
        'color', 'icon', 'is_archived', 'sort_order',
    ];

    protected $casts = [
        'opening_balance_minor' => 'integer',
        'is_archived' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function unit(): int
    {
        return Currency::unitOf($this->currency_code);
    }

    public function typeLabel(): string
    {
        return __('accounts.types.'.$this->type);
    }
}
