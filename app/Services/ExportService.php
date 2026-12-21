<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;

class ExportService
{
    public function __construct(private readonly XlsxWriter $xlsx) {}

    /** @return array{filename: string, content: string} */
    public function transactionsCsv(User $user, array $filters = []): array
    {
        $query = $this->query($user, $filters);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM so Excel opens Arabic correctly
        fputcsv($handle, [
            __('export.date'), __('export.type'), __('export.account'), __('export.category'),
            __('export.amount'), __('export.currency'), __('export.base_amount'), __('export.rate'), __('export.note'),
        ]);

        foreach ($query->cursor() as $transaction) {
            fputcsv($handle, [
                $transaction->occurred_on->format('Y-m-d'),
                __('transactions.types.'.$transaction->type),
                $transaction->account?->name,
                $transaction->category?->label(),
                Money::fromMinor($transaction->amount_minor, Currency::unitOf($transaction->currency_code)),
                $transaction->currency_code,
                Money::fromMinor($transaction->base_amount_minor, Currency::unitOf($user->base_currency)),
                (string) $transaction->fx_rate,
                $transaction->note,
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return [
            'filename' => 'feloosy-transactions-'.now()->format('Y-m-d').'.csv',
            'content' => (string) $content,
        ];
    }

    /** @return array{filename: string, content: string} */
    public function transactionsXlsx(User $user, array $filters = []): array
    {
        $rows = [];
        foreach ($this->query($user, $filters)->cursor() as $transaction) {
            $rows[] = [
                $transaction->occurred_on->format('Y-m-d'),
                __('transactions.types.'.$transaction->type),
                $transaction->account?->name,
                $transaction->category?->label(),
                (float) Money::fromMinor($transaction->amount_minor, Currency::unitOf($transaction->currency_code)),
                $transaction->currency_code,
                (float) Money::fromMinor($transaction->base_amount_minor, Currency::unitOf($user->base_currency)),
                (string) $transaction->fx_rate,
                $transaction->note,
            ];
        }

        $content = $this->xlsx->build([
            __('export.sheet_transactions') => [
                'headers' => [
                    __('export.date'), __('export.type'), __('export.account'), __('export.category'),
                    __('export.amount'), __('export.currency'), __('export.base_amount'), __('export.rate'), __('export.note'),
                ],
                'rows' => $rows,
            ],
        ]);

        return [
            'filename' => 'feloosy-transactions-'.now()->format('Y-m-d').'.xlsx',
            'content' => $content,
        ];
    }

    private function query(User $user, array $filters)
    {
        return Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account', 'category', 'transferAccount'])
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('occurred_on', '<=', $to))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['account_id'] ?? null, fn ($q, $id) => $q->where('account_id', $id))
            ->orderByDesc('occurred_on')
            ->orderByDesc('id');
    }
}
