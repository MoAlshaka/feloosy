<?php

namespace App\Http\Controllers\Web;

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
        $user = $request->user();
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        return view('budgets.index', [
            'month' => $month,
            'rows' => $this->budgets->rowsForMonth($user, $month),
            'totals' => $this->budgets->totalForMonth($user, $month),
            'categories' => $this->budgets->budgetableCategories($user),
            'unbudgeted' => $this->budgets->unbudgetedForMonth($user, $month),
            'previous' => $this->budgets->totalForMonth($user, $month->subMonthNoOverflow()),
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

        Budget::updateOrCreate(
            ['user_id' => $user->id, 'category_id' => $data['category_id'], 'month' => $month->toDateString()],
            [
                'amount_minor' => Money::toMinor($data['amount'], $user->baseUnit()),
                'alert_threshold' => $data['alert_threshold'] ?? 80,
            ],
        );

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])->with('status', __('budgets.saved'));
    }

    public function update(Request $request, int $id)
    {
        $budget = Budget::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'alert_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $budget->update([
            'amount_minor' => Money::toMinor($data['amount'], $request->user()->baseUnit()),
            'alert_threshold' => $data['alert_threshold'] ?? $budget->alert_threshold,
        ]);

        return redirect()->route('budgets.index', ['month' => $budget->month->format('Y-m')])->with('status', __('budgets.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        $budget = Budget::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $month = $budget->month->format('Y-m');
        $budget->delete();

        return redirect()->route('budgets.index', ['month' => $month])->with('status', __('budgets.deleted'));
    }

    /** Copy last month's budgets into this month in one click. */
    public function copy(Request $request)
    {
        $user = $request->user();
        $month = CarbonImmutable::parse($request->input('month', now()->format('Y-m')).'-01')->startOfMonth();
        $previous = $month->subMonthNoOverflow();

        $source = Budget::query()->where('user_id', $user->id)->whereDate('month', $previous->toDateString())->get();
        $copied = 0;

        foreach ($source as $budget) {
            $exists = Budget::query()
                ->where('user_id', $user->id)
                ->where('category_id', $budget->category_id)
                ->whereDate('month', $month->toDateString())
                ->exists();

            if ($exists) {
                continue;
            }

            Budget::create([
                'user_id' => $user->id,
                'category_id' => $budget->category_id,
                'month' => $month->toDateString(),
                'amount_minor' => $budget->amount_minor,
                'alert_threshold' => $budget->alert_threshold,
            ]);
            $copied++;
        }

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])
            ->with('status', __('budgets.copied', ['count' => $copied]));
    }
}
