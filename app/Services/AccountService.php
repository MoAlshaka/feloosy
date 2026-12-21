<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Currency;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function __construct(private readonly FxService $fx) {}

    /**
     * Balance of one account, in its own currency and minor units, derived
     * from the ledger every time it is asked for. Transfers move money between
     * two accounts and never create or destroy it.
     */
    public function balanceMinor(Account $account): int
    {
        $inflow = (int) DB::table('transactions')
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->where('type', 'income')
            ->sum('amount_minor');

        $outflow = (int) DB::table('transactions')
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->whereIn('type', ['expense', 'transfer'])
            ->sum('amount_minor');

        $transfersIn = (int) DB::table('transactions')
            ->where('user_id', $account->user_id)
            ->where('transfer_account_id', $account->id)
            ->where('type', 'transfer')
            ->sum('transfer_amount_minor');

        return (int) $account->opening_balance_minor + $inflow - $outflow + $transfersIn;
    }

    /**
     * Balances for every account of a user in two queries, keyed by account id.
     *
     * @return array<int, int>
     */
    public function balancesFor(User $user): array
    {
        $balances = [];

        foreach ($user->accounts as $account) {
            $balances[$account->id] = (int) $account->opening_balance_minor;
        }

        $legs = DB::table('transactions')
            ->where('user_id', $user->id)
            ->selectRaw('account_id, type, SUM(amount_minor) as total')
            ->groupBy('account_id', 'type')
            ->get();

        foreach ($legs as $leg) {
            if (! isset($balances[$leg->account_id])) {
                continue;
            }

            $total = (int) $leg->total;
            $balances[$leg->account_id] += match ($leg->type) {
                'income' => $total,
                'expense', 'transfer' => -$total,
                default => 0,
            };
        }

        $incoming = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'transfer')
            ->selectRaw('transfer_account_id, SUM(transfer_amount_minor) as total')
            ->groupBy('transfer_account_id')
            ->get();

        foreach ($incoming as $row) {
            if ($row->transfer_account_id === null || ! isset($balances[$row->transfer_account_id])) {
                continue;
            }

            $balances[$row->transfer_account_id] += (int) $row->total;
        }

        return $balances;
    }

    /**
     * Total across accounts, valued in the base currency at the latest known
     * rate. Accounts with no rate yet are reported back so the UI can warn.
     *
     * @return array{minor: int, missing: array<int, string>}
     */
    public function totalInBase(User $user): array
    {
        $total = 0;
        $missing = [];
        $baseUnit = Currency::unitOf($user->base_currency);

        foreach ($this->balancesFor($user) as $accountId => $balance) {
            $account = $user->accounts->firstWhere('id', $accountId);
            if (! $account) {
                continue;
            }

            $rate = $this->fx->latestRate($user, $account->currency_code);
            if ($rate === null) {
                $missing[$account->id] = $account->currency_code;

                continue;
            }

            $total += Money::convert($balance, Currency::unitOf($account->currency_code), $rate, $baseUnit);
        }

        return ['minor' => $total, 'missing' => $missing];
    }
}
