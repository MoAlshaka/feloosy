<?php

namespace App\Http\Controllers\Api\V1;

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
        return response()->json([
            'debts' => array_map(fn ($row) => [
                'id' => $row['debt']->id,
                'direction' => $row['debt']->direction,
                'counterparty' => $row['debt']->counterparty,
                'total_minor' => $row['debt']->total_minor,
                'currency_code' => $row['debt']->currency_code,
                'paid_minor' => $row['paid_minor'],
                'remaining_minor' => $row['remaining_minor'],
                'percent' => $row['percent'],
                'overdue' => $row['overdue'],
                'next_due' => $row['next_due'] ? [
                    'id' => $row['next_due']->id,
                    'sequence' => $row['next_due']->sequence,
                    'due_date' => $row['next_due']->due_date->format('Y-m-d'),
                    'amount_minor' => $row['next_due']->amount_minor,
                ] : null,
            ], $this->debts->rows($request->user())),
            'totals' => $this->debts->totals($request->user()),
        ]);
    }

    public function show(Request $request, Debt $debt)
    {
        abort_if($debt->user_id !== $request->user()->id, 404);

        return response()->json([
            'debt' => [
                'id' => $debt->id,
                'direction' => $debt->direction,
                'counterparty' => $debt->counterparty,
                'total_minor' => $debt->total_minor,
                'currency_code' => $debt->currency_code,
                'installments' => $debt->installments->map(fn (Installment $installment) => [
                    'id' => $installment->id,
                    'sequence' => $installment->sequence,
                    'due_date' => $installment->due_date->format('Y-m-d'),
                    'amount_minor' => $installment->amount_minor,
                    'paid' => $installment->isPaid(),
                    'paid_at' => $installment->paid_at?->toIso8601String(),
                    'overdue' => $installment->isOverdue(),
                ]),
            ],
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

        $debt = $this->debts->create($request->user(), $data);

        return response()->json(['debt' => ['id' => $debt->id, 'installments' => $debt->installments->count()]], 201);
    }

    public function pay(Request $request, Installment $installment)
    {
        abort_if($installment->debt->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'account_id' => ['nullable', 'integer'],
            'create_transaction' => ['nullable', 'boolean'],
        ]);

        $this->debts->pay($installment, (bool) ($data['create_transaction'] ?? false), $data['account_id'] ?? null);

        return response()->json(['installment' => ['id' => $installment->id, 'paid' => $installment->refresh()->isPaid()]]);
    }

    public function unpay(Request $request, Installment $installment)
    {
        abort_if($installment->debt->user_id !== $request->user()->id, 404);
        $this->debts->unpay($installment);

        return response()->json(['installment' => ['id' => $installment->id, 'paid' => false]]);
    }

    public function destroy(Request $request, Debt $debt)
    {
        abort_if($debt->user_id !== $request->user()->id, 404);
        $debt->delete();

        return response()->json(['message' => 'deleted']);
    }
}
