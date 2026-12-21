<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Installment extends Model
{
    protected $fillable = ['debt_id', 'sequence', 'due_date', 'amount_minor', 'paid_at', 'paid_transaction_id'];

    protected $casts = [
        'sequence' => 'integer',
        'due_date' => 'date',
        'amount_minor' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date->isBefore(now()->startOfDay());
    }
}
