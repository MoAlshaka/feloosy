<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use App\Models\Currency;
use App\Services\AccountService;
use App\Services\TransactionService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountService $balances,
        private readonly TransactionService $transactions,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $balances = $this->balances->balancesFor($user);

        $accounts = $user->accounts()->get()
            ->map(fn ($account) => (new AccountResource($account))->additional(['balance_minor' => $balances[$account->id] ?? 0]));

        return response()->json([
            'accounts' => $accounts,
            'total' => $this->balances->totalInBase($user),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'currency_code' => ['required', 'string', 'size:3'],
            'opening_balance' => ['nullable', 'numeric'],
        ]);

        $currency = strtoupper($data['currency_code']);

        $account = Account::create([
            'user_id' => $request->user()->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'currency_code' => $currency,
            'opening_balance_minor' => Money::toMinor($data['opening_balance'] ?? 0, Currency::unitOf($currency)),
            'color' => match ($data['type']) {
                'bank' => '#60A5FA',
                'wallet' => '#C084FC',
                default => '#2DD4BF',
            },
            'icon' => $data['type'],
        ]);

        return response()->json([
            'account' => (new AccountResource($account))->additional(['balance_minor' => $account->opening_balance_minor]),
        ], 201);
    }

    public function update(Request $request, Account $account)
    {
        abort_if($account->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'type' => ['sometimes', Rule::in(Account::TYPES)],
            'opening_balance' => ['sometimes', 'numeric'],
            'is_archived' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['opening_balance'])) {
            $data['opening_balance_minor'] = Money::toMinor($data['opening_balance'], $account->unit());
            unset($data['opening_balance']);
        }

        $account->update($data);
        $balances = $this->balances->balancesFor($request->user());

        return response()->json([
            'account' => (new AccountResource($account->refresh()))->additional(['balance_minor' => $balances[$account->id] ?? 0]),
        ]);
    }

    public function destroy(Request $request, Account $account)
    {
        abort_if($account->user_id !== $request->user()->id, 404);

        if ($account->transactions()->exists()) {
            return response()->json(['message' => __('accounts.has_transactions')], 422);
        }

        $account->delete();

        return response()->json(['message' => 'deleted']);
    }

    public function transfer(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer'],
            'transfer_account_id' => ['required', 'integer', 'different:account_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transfer_amount' => ['nullable', 'numeric', 'gt:0'],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'client_uuid' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $transaction = $this->transactions->create($request->user(), $data + ['type' => 'transfer']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['transaction_id' => $transaction->id], 201);
    }
}
