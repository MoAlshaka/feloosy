<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Services\BudgetService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgets) {}

    public function index(Request $request)
    {
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        return response()->json([
            'month' => $month->format('Y-m'),
            'budgets' => array_map(fn ($row) => $this->payload($row), $this->budgets->rowsForMonth($request->user(), $month)),
            'totals' => $this->budgets->totalForMonth($request->user(), $month),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'category_id' => ['required', 'integer'],
            'month' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'alert_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $month = CarbonImmutable::parse($data['month'])->startOfMonth();

        $budget = Budget::updateOrCreate(
            ['user_id' => $user->id, 'category_id' => $data['category_id'], 'month' => $month->toDateString()],
            ['amount_minor' => Money::toMinor($data['amount'], $user->baseUnit()), 'alert_threshold' => $data['alert_threshold'] ?? 80],
        );

        return response()->json(['budget' => $this->budgetPayload($budget->load('category'))], 201);
    }

    public function update(Request $request, Budget $budget)
    {
        abort_if($budget->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'alert_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $budget->update([
            'amount_minor' => Money::toMinor($data['amount'], $request->user()->baseUnit()),
            'alert_threshold' => $data['alert_threshold'] ?? $budget->alert_threshold,
        ]);

        return response()->json(['budget' => $this->budgetPayload($budget->refresh()->load('category'))]);
    }

    public function destroy(Request $request, Budget $budget)
    {
        abort_if($budget->user_id !== $request->user()->id, 404);
        $budget->delete();

        return response()->json(['message' => 'deleted']);
    }

    private function payload(array $row): array
    {
        return [
            'id' => $row['budget']->id,
            'category_id' => $row['budget']->category_id,
            'category' => $row['budget']->category?->label(),
            'color' => $row['budget']->category?->color,
            'month' => $row['budget']->month->format('Y-m'),
            'amount_minor' => $row['budget']->amount_minor,
            'spent_minor' => $row['spent_minor'],
            'remaining_minor' => $row['remaining_minor'],
            'percent' => $row['percent'],
            'state' => $row['state'],
            'alert_threshold' => $row['budget']->alert_threshold,
        ];
    }

    private function budgetPayload(Budget $budget): array
    {
        return [
            'id' => $budget->id,
            'category_id' => $budget->category_id,
            'category' => $budget->category?->label(),
            'month' => $budget->month->format('Y-m'),
            'amount_minor' => $budget->amount_minor,
            'amount' => Money::fromMinor($budget->amount_minor, $budget->user->baseUnit()),
            'alert_threshold' => $budget->alert_threshold,
        ];
    }
}
