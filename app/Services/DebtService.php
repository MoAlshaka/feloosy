<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\Debt;
use App\Models\Installment;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DebtService
{
    public function __construct(private readonly TransactionService $transactions) {}

    /**
     * Create a debt and split it into equal installments. The remainder from
     * the division lands on the last installment so the parts always add up
     * to the total exactly.
     */
    public function create(User $user, array $data): Debt
    {
        $totalMinor = Money::toMinor($data['total'] ?? 0, Currency::unitOf($data['currency_code'] ?? $user->base_currency));
        $count = max(1, (int) ($data['installments_count'] ?? 1));
        $firstDue = CarbonImmutable::parse($data['first_due_date'] ?? now()->toDateString());

        if ($totalMinor <= 0) {
            throw new InvalidArgumentException(__('errors.amount_positive'));
        }

        return DB::transaction(function () use ($user, $data, $totalMinor, $count, $firstDue) {
            $debt = Debt::create([
                'user_id' => $user->id,
                'direction' => $data['direction'],
                'counterparty' => $data['counterparty'],
                'total_minor' => $totalMinor,
                'currency_code' => $data['currency_code'] ?? $user->base_currency,
                'starts_on' => $data['starts_on'] ?? now()->toDateString(),
                'note' => $data['note'] ?? null,
            ]);

            $base = intdiv($totalMinor, $count);
            $remainder = $totalMinor - ($base * $count);

            for ($i = 1; $i <= $count; $i++) {
                $amount = $base + ($i === $count ? $remainder : 0);

                Installment::create([
                    'debt_id' => $debt->id,
                    'sequence' => $i,
                    'due_date' => $firstDue->addMonthsNoOverflow($i - 1)->toDateString(),
                    'amount_minor' => $amount,
                ]);
            }

            return $debt->load('installments');
        });
    }

    /** Mark an installment paid, optionally writing the matching income/expense. */
    public function pay(Installment $installment, bool $createTransaction = false, ?int $accountId = null): Installment
    {
        if ($installment->isPaid()) {
            return $installment;
        }

        return DB::transaction(function () use ($installment, $createTransaction, $accountId) {
            $debt = $installment->debt;
            $transactionId = null;

            if ($createTransaction && $accountId) {
                $transaction = $this->transactions->create($debt->user, [
                    'type' => $debt->direction === 'owed_to_me' ? 'income' : 'expense',
                    'account_id' => $accountId,
                    'amount' => Money::fromMinor($installment->amount_minor, Currency::unitOf($debt->currency_code)),
                    'occurred_on' => now()->toDateString(),
                    'note' => __('debts.payment_note', ['name' => $debt->counterparty, 'n' => $installment->sequence]),
                ]);
                $transactionId = $transaction->id;
            }

            $installment->update([
                'paid_at' => now(),
                'paid_transaction_id' => $transactionId,
            ]);

            return $installment->refresh();
        });
    }

    public function unpay(Installment $installment): Installment
    {
        return DB::transaction(function () use ($installment) {
            $txId = $installment->paid_transaction_id;
            $installment->update(['paid_at' => null, 'paid_transaction_id' => null]);

            if ($txId) {
                \App\Models\Transaction::query()->whereKey($txId)->delete();
            }

            return $installment->refresh();
        });
    }

    /** @return array<int, array{debt: Debt, paid_minor: int, remaining_minor: int, percent: float, next_due: ?Installment, overdue: int}> */
    public function rows(User $user): array
    {
        return $user->debts()->with('installments')->orderBy('starts_on')->get()->map(function (Debt $debt) {
            $paid = (int) $debt->installments->whereNotNull('paid_at')->sum('amount_minor');
            $next = $debt->installments->whereNull('paid_at')->sortBy('due_date')->first();
            $overdue = $debt->installments->filter(fn (Installment $i) => $i->isOverdue())->count();

            return [
                'debt' => $debt,
                'paid_minor' => $paid,
                'remaining_minor' => $debt->total_minor - $paid,
                'percent' => $debt->total_minor > 0 ? round($paid / $debt->total_minor * 100, 1) : 0.0,
                'next_due' => $next,
                'overdue' => $overdue,
            ];
        })->all();
    }

    public function totals(User $user): array
    {
        $rows = $this->rows($user);
        $byMe = array_filter($rows, fn ($row) => $row['debt']->direction === 'owed_by_me');
        $toMe = array_filter($rows, fn ($row) => $row['debt']->direction === 'owed_to_me');

        return [
            'owed_by_me_minor' => array_sum(array_map(fn ($row) => $row['remaining_minor'], $byMe)),
            'owed_to_me_minor' => array_sum(array_map(fn ($row) => $row['remaining_minor'], $toMe)),
            'installments_left' => array_sum(array_map(fn ($row) => $row['debt']->installments->whereNull('paid_at')->count(), $rows)),
            'overdue_count' => array_sum(array_map(fn ($row) => $row['overdue'], $rows)),
        ];
    }
}
