<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringRule extends Model
{
    public const FREQUENCIES = ['monthly', 'weekly', 'yearly'];

    protected $fillable = [
        'user_id', 'account_id', 'category_id', 'type', 'title', 'amount_minor',
        'currency_code', 'frequency', 'due_day', 'due_month', 'starts_on',
        'next_run_on', 'remind_days_before', 'auto_generate', 'is_active', 'last_generated_on',
    ];

    protected $casts = [
        'amount_minor' => 'integer',
        'due_day' => 'integer',
        'due_month' => 'integer',
        'starts_on' => 'date',
        'next_run_on' => 'date',
        'last_generated_on' => 'date',
        'remind_days_before' => 'integer',
        'auto_generate' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
