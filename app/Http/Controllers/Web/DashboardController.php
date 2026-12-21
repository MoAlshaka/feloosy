<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\AccountService;
use App\Services\BudgetService;
use App\Services\DebtService;
use App\Services\GoalService;
use App\Services\RecurringService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly ReportService $reports,
        private readonly BudgetService $budgets,
        private readonly RecurringService $recurring,
        private readonly GoalService $goals,
        private readonly DebtService $debts,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        $balances = $this->accounts->balancesFor($user);
        $total = $this->accounts->totalInBase($user);
        $overview = $this->reports->monthOverMonth($user, $month);
        $budgetRows = $this->budgets->rowsForMonth($user, $month);
        $budgetTotals = $this->budgets->totalForMonth($user, $month);

        $recent = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account', 'category', 'transferAccount'])
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('dashboard', [
            'month' => $month,
            'accounts' => $user->accounts,
            'balances' => $balances,
            'totalBalance' => $total,
            'overview' => $overview,
            'budgetRows' => $budgetRows,
            'budgetTotals' => $budgetTotals,
            'recent' => $recent,
            'upcoming' => $this->recurring->upcoming($user, 7),
            'goals' => $this->goals->rows($user),
            'debtTotals' => $this->debts->totals($user),
            'topCategories' => $this->reports->topCategories($user, $month->toDateString(), $month->endOfMonth()->toDateString(), 5),
            'series' => array_slice($this->reports->monthlySeries($user, $month->year), 0, $month->month),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
