<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    /** First and last day of the month the given date falls in. */
    public function bounds(CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'));

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }

    /** Amount spent (base currency, minor units) on a category inside a date range. */
    public function spentMinor(User $user, int $categoryId, string $from, string $to): int
    {
        return (int) DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->where('category_id', $categoryId)
            ->whereBetween('occurred_on', [$from, $to])
            ->sum('base_amount_minor');
    }

    /**
     * Every budget for a month with what has been spent against it.
     *
     * @return array<int, array{budget: Budget, spent_minor: int, remaining_minor: int, percent: float, state: string}>
     */
    public function rowsForMonth(User $user, CarbonInterface $month): array
    {
        [$from, $to] = $this->bounds($month);

        $budgets = Budget::query()
            ->where('user_id', $user->id)
            ->whereDate('month', $from)
            ->with('category')
            ->get();

        $spent = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('occurred_on', [$from, $to])
            ->selectRaw('category_id, SUM(base_amount_minor) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        $rows = [];

        foreach ($budgets as $budget) {
            $spentMinor = (int) ($spent[$budget->category_id] ?? 0);
            $percent = $budget->amount_minor > 0 ? round($spentMinor / $budget->amount_minor * 100, 1) : 0.0;

            $rows[] = [
                'budget' => $budget,
                'spent_minor' => $spentMinor,
                'remaining_minor' => $budget->amount_minor - $spentMinor,
                'percent' => $percent,
                'state' => $this->state($percent, $budget->alert_threshold),
            ];
        }

        usort($rows, fn ($a, $b) => $b['percent'] <=> $a['percent']);

        return $rows;
    }

    public function state(float $percent, int $threshold): string
    {
        return match (true) {
            $percent >= 100 => 'over',
            $percent >= $threshold => 'warn',
            default => 'ok',
        };
    }

    /** Categories of the user that could carry a budget (expenses only). */
    public function budgetableCategories(User $user)
    {
        return Category::query()
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Categories the user actually spent on this month that have no budget.
     * Without this the budgets page hides the biggest expense of the month
     * (rent, usually) and its total disagrees with the dashboard.
     *
     * @return array<int, array{category: ?Category, spent_minor: int, entries: int}>
     */
    public function unbudgetedForMonth(User $user, CarbonInterface $month): array
    {
        [$from, $to] = $this->bounds($month);

        $budgeted = Budget::query()
            ->where('user_id', $user->id)
            ->whereDate('month', $from)
            ->pluck('category_id')
            ->all();

        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('occurred_on', [$from, $to])
            ->when($budgeted !== [], fn ($query) => $query->whereNotIn('category_id', $budgeted))
            ->selectRaw('category_id, SUM(base_amount_minor) as total, COUNT(*) as entries')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get();

        $categories = Category::query()
            ->whereIn('id', $rows->pluck('category_id')->filter())
            ->get()
            ->keyBy('id');

        return $rows->map(fn ($row) => [
            'category' => $categories[$row->category_id] ?? null,
            'spent_minor' => (int) $row->total,
            'entries' => (int) $row->entries,
        ])->all();
    }

    public function totalForMonth(User $user, CarbonInterface $month): array
    {
        [$from, $to] = $this->bounds($month);

        $rows = $this->rowsForMonth($user, $month);
        $planned = array_sum(array_map(fn ($row) => $row['budget']->amount_minor, $rows));
        $spent = array_sum(array_map(fn ($row) => $row['spent_minor'], $rows));
        $unbudgeted = array_sum(array_map(fn ($row) => $row['spent_minor'], $this->unbudgetedForMonth($user, $month)));

        $monthSpent = (int) DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('occurred_on', [$from, $to])
            ->sum('base_amount_minor');

        return [
            'planned_minor' => $planned,
            'spent_minor' => $spent,
            'remaining_minor' => $planned - $spent,
            'percent' => $planned > 0 ? round($spent / $planned * 100, 1) : 0.0,
            'count' => count($rows),
            'unbudgeted_minor' => $unbudgeted,
            'month_spent_minor' => $monthSpent,
        ];
    }
}
