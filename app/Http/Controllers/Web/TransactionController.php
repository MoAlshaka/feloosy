<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\MissingExchangeRateException;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'type' => ['nullable', 'in:income,expense,transfer'],
            'account_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account', 'category', 'transferAccount'])
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('occurred_on', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('occurred_on', '<=', $to))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['account_id'] ?? null, fn ($q, $id) => $q->where(fn ($inner) => $inner->where('account_id', $id)->orWhere('transfer_account_id', $id)))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('note', 'like', '%'.$term.'%'))
            ->orderByDesc('occurred_on')
            ->orderByDesc('id');

        $totals = (clone $query)
            ->reorder()
            ->selectRaw("COALESCE(SUM(CASE WHEN type='income' THEN base_amount_minor ELSE 0 END),0) as income, COALESCE(SUM(CASE WHEN type='expense' THEN base_amount_minor ELSE 0 END),0) as expense")
            ->first();

        return view('transactions.index', [
            'transactions' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'accounts' => $user->accounts,
            'categories' => $user->categories,
            'totals' => ['income' => (int) ($totals->income ?? 0), 'expense' => (int) ($totals->expense ?? 0)],
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();

        return view('transactions.create', [
            'accounts' => $user->accounts,
            'categories' => $user->categories,
            'transaction' => new Transaction([
                'type' => $request->string('type', 'expense')->toString(),
                'occurred_on' => now()->toDateString(),
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        try {
            $this->transactions->create($request->user(), $data);
        } catch (MissingExchangeRateException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('transactions.index')->with('status', __('transactions.saved'));
    }

    public function edit(Request $request, int $id)
    {
        $user = $request->user();
        $transaction = Transaction::query()->where('user_id', $user->id)->with(['account', 'category', 'transferAccount'])->findOrFail($id);

        return view('transactions.edit', [
            'transaction' => $transaction,
            'accounts' => $user->accounts,
            'categories' => $user->categories,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $transaction = Transaction::query()->where('user_id', $user->id)->findOrFail($id);
        $data = $this->validated($request);

        try {
            $this->transactions->update($user, $transaction, $data);
        } catch (MissingExchangeRateException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('transactions.index')->with('status', __('transactions.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        $transaction = Transaction::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $this->transactions->delete($transaction);

        return redirect()->route('transactions.index')->with('status', __('transactions.deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:income,expense,transfer'],
            'account_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transfer_account_id' => ['nullable', 'required_if:type,transfer', 'integer'],
            'transfer_amount' => ['nullable', 'numeric', 'gt:0'],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
