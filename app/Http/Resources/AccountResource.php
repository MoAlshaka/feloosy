<?php

namespace App\Http\Resources;

use App\Models\Currency;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $balance = $this->additional['balance_minor'] ?? null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'currency_code' => $this->currency_code,
            'balance_minor' => $balance,
            'balance' => $balance === null ? null : Money::fromMinor($balance, Currency::unitOf($this->currency_code)),
            'opening_balance_minor' => $this->opening_balance_minor,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_archived' => (bool) $this->is_archived,
        ];
    }
}
