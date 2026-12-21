<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Debt extends Model
{
    public const DIRECTIONS = ['owed_by_me', 'owed_to_me'];

    protected $fillable = ['user_id', 'direction', 'counterparty', 'total_minor', 'currency_code', 'starts_on', 'note'];

    protected $casts = [
        'total_minor' => 'integer',
        'starts_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }

    public function unit(): int
    {
        return Currency::unitOf($this->currency_code);
    }
}
