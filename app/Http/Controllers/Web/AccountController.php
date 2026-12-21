<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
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

        return view('accounts.index', [
            'accounts' => $user->accounts()->withCount('transactions')->get(),
            'balances' => $this->balances->balancesFor($user),
            'total' => $this->balances->totalInBase($user),
            'currencies' => $this->currencyCodes($user),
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

        Account::create([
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

        return redirect()->route('accounts.index')->with('status', __('accounts.saved'));
    }

    public function update(Request $request, int $id)
    {
        $account = Account::query()->where('user_id', $request->user()->id)->findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(Account::TYPES)],
            'opening_balance' => ['nullable', 'numeric'],
            'is_archived' => ['nullable', 'boolean'],
        ]);

        $account->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'opening_balance_minor' => Money::toMinor($data['opening_balance'] ?? 0, $account->unit()),
            'is_archived' => (bool) ($data['is_archived'] ?? false),
        ]);

        return redirect()->route('accounts.index')->with('status', __('accounts.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        $account = Account::query()->where('user_id', $request->user()->id)->findOrFail($id);

        $used = $account->transactions()->exists()
            || \App\Models\Transaction::query()->where('transfer_account_id', $account->id)->exists();

        if ($used) {
            return back()->withErrors(['account' => __('accounts.has_transactions')]);
        }

        $account->delete();

        return redirect()->route('accounts.index')->with('status', __('accounts.deleted'));
    }

    /** Move money between two accounts from the accounts screen. */
    public function transfer(Request $request)
    {
        $data = $request->validate([
            'account_id' => ['required', 'integer'],
            'transfer_account_id' => ['required', 'integer', 'different:account_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transfer_amount' => ['nullable', 'numeric', 'gt:0'],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->transactions->create($request->user(), $data + ['type' => 'transfer']);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('accounts.index')->with('status', __('accounts.transferred'));
    }

    private function currencyCodes($user): array
    {
        $codes = Currency::query()->where('is_active', true)->orderBy('code')->pluck('code')->all();
        $codes[] = $user->base_currency;

        return array_values(array_unique($codes));
    }
}
