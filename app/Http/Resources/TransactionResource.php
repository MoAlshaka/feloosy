<?php

namespace App\Http\Resources;

use App\Models\Currency;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $baseUnit = Currency::unitOf($this->user?->base_currency ?? config('feloosy.base_currency'));

        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount_minor' => $this->amount_minor,
            'amount' => Money::fromMinor($this->amount_minor, Currency::unitOf($this->currency_code)),
            'currency_code' => $this->currency_code,
            'fx_rate' => (string) $this->fx_rate,
            'base_amount_minor' => $this->base_amount_minor,
            'base_amount' => Money::fromMinor($this->base_amount_minor, $baseUnit),
            'occurred_on' => $this->occurred_on?->format('Y-m-d'),
            'note' => $this->note,
            'attachment_path' => $this->attachment_path,
            'is_recurring' => $this->recurring_rule_id !== null,
            'account' => [
                'id' => $this->account?->id,
                'name' => $this->account?->name,
                'type' => $this->account?->type,
                'currency_code' => $this->account?->currency_code,
            ],
            'category' => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->label(),
                'color' => $this->category->color,
                'icon' => $this->category->icon,
                'type' => $this->category->type,
            ] : null,
            'transfer_account' => $this->transferAccount ? [
                'id' => $this->transferAccount->id,
                'name' => $this->transferAccount->name,
                'currency_code' => $this->transferAccount->currency_code,
            ] : null,
            'transfer_amount_minor' => $this->transfer_amount_minor,
            'transfer_amount' => $this->transfer_amount_minor === null
                ? null
                : Money::fromMinor($this->transfer_amount_minor, Currency::unitOf($this->transfer_currency_code)),
            'transfer_currency_code' => $this->transfer_currency_code,
            'client_uuid' => $this->client_uuid,
        ];
    }
}
