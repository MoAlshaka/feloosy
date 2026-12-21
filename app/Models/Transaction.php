<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const TYPES = ['income', 'expense', 'transfer'];

    protected $fillable = [
        'user_id', 'type', 'account_id', 'category_id',
        'amount_minor', 'currency_code', 'fx_rate', 'base_amount_minor',
        'transfer_account_id', 'transfer_amount_minor', 'transfer_currency_code',
        'transfer_fx_rate', 'transfer_base_amount_minor',
        'occurred_on', 'note', 'attachment_path',
        'recurring_rule_id', 'recurring_period', 'client_uuid',
    ];

    protected $casts = [
        'amount_minor' => 'integer',
        'base_amount_minor' => 'integer',
        'transfer_amount_minor' => 'integer',
        'transfer_base_amount_minor' => 'integer',
        'fx_rate' => 'decimal:8',
        'transfer_fx_rate' => 'decimal:8',
        'occurred_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function transferAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'transfer_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function recurringRule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class);
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('occurred_on', [$from, $to]);
    }

    /** Only the entries that count as real income or spending (transfers never do). */
    public function scopeCashflow(Builder $query): Builder
    {
        return $query->whereIn('type', ['income', 'expense']);
    }

    public function isTransfer(): bool
    {
        return $this->type === 'transfer';
    }

    /**
     * Effect of this entry on a given account, in that account's own currency
     * and minor units. Used for the ledger view of an account.
     */
    public function effectOn(Account $account): int
    {
        if ($this->account_id === $account->id) {
            return match ($this->type) {
                'income' => $this->amount_minor,
                'expense', 'transfer' => -$this->amount_minor,
                default => 0,
            };
        }

        if ($this->type === 'transfer' && $this->transfer_account_id === $account->id) {
            return (int) $this->transfer_amount_minor;
        }

        return 0;
    }
}
