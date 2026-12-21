<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\BudgetService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AccountService $accounts,
        private readonly BudgetService $budgets,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();
        $year = (int) $request->input('year', $month->year);

        $from = $month->toDateString();
        $to = $month->endOfMonth()->toDateString();

        return view('reports.index', [
            'month' => $month,
            'year' => $year,
            'overview' => $this->reports->monthOverMonth($user, $month),
            'topCategories' => $this->reports->topCategories($user, $from, $to, 8),
            'topIncome' => $this->reports->topCategories($user, $from, $to, 5, 'income'),
            'byAccount' => $this->reports->byAccount($user, $from, $to),
            'series' => $this->reports->monthlySeries($user, $year),
            'yearly' => $this->reports->summary($user, "{$year}-01-01", "{$year}-12-31"),
            'budgetTotals' => $this->budgets->totalForMonth($user, $month),
            'balances' => $this->accounts->balancesFor($user),
            'years' => range((int) now()->year + 1, (int) now()->year - 4),
        ]);
    }
}
