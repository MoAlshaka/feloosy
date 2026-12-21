<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransactionService
{
    public function __construct(private readonly FxService $fx) {}

    /**
     * Create an income, expense or transfer entry.
     *
     * The amount is stored in the account's own currency together with the
     * exchange rate used at that moment, so later rate edits cannot change the
     * past. A transfer writes one row holding both legs, which keeps it out of
     * the income and expense reports by construction.
     */
    public function create(User $user, array $data): Transaction
    {
        if (! empty($data['client_uuid'])) {
            $existing = Transaction::query()
                ->where('user_id', $user->id)
                ->where('client_uuid', $data['client_uuid'])
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $type = $data['type'] ?? 'expense';
        if (! in_array($type, Transaction::TYPES, true)) {
            throw new InvalidArgumentException(__('errors.invalid_type'));
        }

        $account = $this->account($user, $data['account_id'] ?? null);
        $occurredOn = CarbonImmutable::parse($data['occurred_on'] ?? now()->toDateString())->startOfDay();
        $unit = Currency::unitOf($account->currency_code);
        $amountMinor = Money::toMinor($data['amount'] ?? 0, $unit);

        if ($amountMinor <= 0) {
            throw new InvalidArgumentException(__('errors.amount_positive'));
        }

        $attributes = [
            'user_id' => $user->id,
            'type' => $type,
            'account_id' => $account->id,
            'category_id' => $this->categoryId($user, $data['category_id'] ?? null, $type),
            'amount_minor' => $amountMinor,
            'currency_code' => $account->currency_code,
            'occurred_on' => $occurredOn->toDateString(),
            'note' => isset($data['note']) ? mb_substr((string) $data['note'], 0, 255) : null,
            'attachment_path' => $data['attachment_path'] ?? null,
            'client_uuid' => $data['client_uuid'] ?? null,
            'recurring_rule_id' => $data['recurring_rule_id'] ?? null,
            'recurring_period' => $data['recurring_period'] ?? null,
        ];

        $base = $this->fx->toBase($user, $amountMinor, $account->currency_code, $occurredOn);
        $attributes['fx_rate'] = $base['rate'];
        $attributes['base_amount_minor'] = $base['base_minor'];

        if ($type === 'transfer') {
            $target = $this->account($user, $data['transfer_account_id'] ?? null);

            if ($target->id === $account->id) {
                throw new InvalidArgumentException(__('errors.transfer_same_account'));
            }

            $targetUnit = Currency::unitOf($target->currency_code);
            $targetMinor = isset($data['transfer_amount']) && $data['transfer_amount'] !== ''
                ? Money::toMinor($data['transfer_amount'], $targetUnit)
                : $this->convertMinor($user, $amountMinor, $account->currency_code, $target->currency_code, $occurredOn);

            if ($targetMinor <= 0) {
                throw new InvalidArgumentException(__('errors.amount_positive'));
            }

            $targetBase = $this->fx->toBase($user, $targetMinor, $target->currency_code, $occurredOn);

            $attributes['transfer_account_id'] = $target->id;
            $attributes['transfer_amount_minor'] = $targetMinor;
            $attributes['transfer_currency_code'] = $target->currency_code;
            $attributes['transfer_fx_rate'] = $targetBase['rate'];
            $attributes['transfer_base_amount_minor'] = $targetBase['base_minor'];
            $attributes['category_id'] = null;
        }

        return DB::transaction(function () use ($attributes, $user) {
            try {
                // Its own savepoint: a unique violation aborts the surrounding
                // transaction on Postgres, so the recovery query below has to
                // run after the failed insert has been contained.
                return DB::transaction(fn () => Transaction::create($attributes));
            } catch (UniqueConstraintViolationException $e) {
                // A recurring bill for this period already exists, or the client
                // retried a queued entry: return what is already stored.
                $existing = Transaction::query()
                    ->where('user_id', $user->id)
                    ->when($attributes['client_uuid'] ?? null, fn ($q) => $q->where('client_uuid', $attributes['client_uuid']))
                    ->when($attributes['recurring_rule_id'] ?? null, fn ($q) => $q->where('recurring_rule_id', $attributes['recurring_rule_id'])
                        ->where('recurring_period', $attributes['recurring_period']))
                    ->first();

                if ($existing) {
                    return $existing;
                }

                throw $e;
            }
        });
    }

    public function update(User $user, Transaction $transaction, array $data): Transaction
    {
        if ($transaction->user_id !== $user->id) {
            throw new InvalidArgumentException(__('errors.not_found'));
        }

        $merged = array_merge([
            'type' => $transaction->type,
            'account_id' => $data['account_id'] ?? $transaction->account_id,
            'category_id' => $data['category_id'] ?? $transaction->category_id,
            'transfer_account_id' => $data['transfer_account_id'] ?? $transaction->transfer_account_id,
            'transfer_amount' => $data['transfer_amount'] ?? ($transaction->transfer_amount_minor !== null
                ? Money::fromMinor($transaction->transfer_amount_minor, Currency::unitOf($transaction->transfer_currency_code))
                : null),
            'occurred_on' => $data['occurred_on'] ?? $transaction->occurred_on->toDateString(),
            'note' => $data['note'] ?? $transaction->note,
            'attachment_path' => $data['attachment_path'] ?? $transaction->attachment_path,
            'recurring_rule_id' => $transaction->recurring_rule_id,
            'recurring_period' => $transaction->recurring_period,
            'client_uuid' => null,
        ], $data);

        // Delete inside a transaction, then re-create: a validation or rate
        // failure rolls the delete back and leaves the original entry intact.
        return DB::transaction(function () use ($user, $transaction, $merged) {
            $transaction->delete();

            return $this->create($user, $merged);
        });
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    private function convertMinor(User $user, int $minor, string $from, string $to, CarbonInterface $date): int
    {
        if (strtoupper($from) === strtoupper($to)) {
            return $minor;
        }

        $rate = $this->fx->crossRate($user, $from, $to, $date);

        return Money::convert($minor, Currency::unitOf($from), $rate, Currency::unitOf($to));
    }

    private function account(User $user, mixed $id): Account
    {
        $account = Account::query()->where('user_id', $user->id)->find($id);

        if (! $account) {
            throw new InvalidArgumentException(__('errors.account_not_found'));
        }

        return $account;
    }

    private function categoryId(User $user, mixed $id, string $type): ?int
    {
        if ($type === 'transfer' || $id === null || $id === '') {
            return null;
        }

        $category = Category::query()->where('user_id', $user->id)->find($id);

        if (! $category) {
            throw new InvalidArgumentException(__('errors.category_not_found'));
        }

        if ($category->type !== $type) {
            throw new InvalidArgumentException(__('errors.category_type_mismatch'));
        }

        return $category->id;
    }
}
