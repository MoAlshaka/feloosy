<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Debt;
use App\Models\Installment;
use App\Services\DebtService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DebtController extends Controller
{
    public function __construct(private readonly DebtService $debts) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('debts.index', [
            'rows' => $this->debts->rows($user),
            'totals' => $this->debts->totals($user),
            'currencies' => $user->accounts->pluck('currency_code')->push($user->base_currency)->unique()->values(),
        ]);
    }

    public function show(Request $request, int $id)
    {
        $debt = Debt::query()->where('user_id', $request->user()->id)->with('installments')->findOrFail($id);

        return view('debts.show', [
            'debt' => $debt,
            'accounts' => $request->user()->accounts,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in(Debt::DIRECTIONS)],
            'counterparty' => ['required', 'string', 'max:80'],
            'total' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['required', 'string', 'size:3'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:120'],
            'first_due_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $data['currency_code'] = strtoupper($data['currency_code']);

        try {
            $this->debts->create($request->user(), $data);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['total' => $e->getMessage()]);
        }

        return redirect()->route('debts.index')->with('status', __('debts.saved'));
    }

    public function pay(Request $request, int $installmentId)
    {
        $installment = Installment::query()
            ->whereHas('debt', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($installmentId);

        $data = $request->validate([
            'account_id' => ['nullable', 'integer'],
            'create_transaction' => ['nullable', 'boolean'],
        ]);

        $this->debts->pay($installment, (bool) ($data['create_transaction'] ?? false), $data['account_id'] ?? null);

        return back()->with('status', __('debts.paid'));
    }

    public function unpay(Request $request, int $installmentId)
    {
        $installment = Installment::query()
            ->whereHas('debt', fn ($query) => $query->where('user_id', $request->user()->id))
            ->findOrFail($installmentId);

        $this->debts->unpay($installment);

        return back()->with('status', __('debts.unpaid'));
    }

    public function destroy(Request $request, int $id)
    {
        $debt = Debt::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $debt->delete();

        return redirect()->route('debts.index')->with('status', __('debts.deleted'));
    }
}
