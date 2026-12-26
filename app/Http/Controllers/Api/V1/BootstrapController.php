<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountResource;
use App\Http\Resources\CategoryResource;
use App\Models\Currency;
use App\Services\AccountService;
use App\Services\BudgetService;
use App\Services\DebtService;
use App\Services\FxService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BootstrapController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly BudgetService $budgets,
        private readonly ReportService $reports,
        private readonly DebtService $debts,
        private readonly FxService $fx,
    ) {}

    /**
     * One call that gives the app everything it needs for a cold start: the
     * profile, accounts with balances, categories, this month's budgets and
     * summary, the frequent-entry templates and the unread count.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $month = CarbonImmutable::now()->startOfMonth();
        $balances = $this->accounts->balancesFor($user);

        $accountResources = $user->accounts()->where('is_archived', false)->get()
            ->map(fn ($account) => (new AccountResource($account))->additional(['balance_minor' => $balances[$account->id] ?? 0]));

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'base_currency' => $user->base_currency,
                'locale' => $user->locale,
                'daily_nudge_enabled' => $user->daily_nudge_enabled,
                'daily_nudge_time' => $user->daily_nudge_time,
                'remind_before_days' => $user->remind_before_days,
            ],
            'accounts' => $accountResources,
            'total_balance' => $this->accounts->totalInBase($user),
            'categories' => CategoryResource::collection($user->categories()->get()),
            'currencies' => $this->currencies($user),
            'budgets' => array_map(fn ($row) => $this->budgetPayload($row), $this->budgets->rowsForMonth($user, $month)),
            'unbudgeted' => array_map(fn ($row) => [
                'category_id' => $row['category']?->id,
                'category' => $row['category']?->label(),
                'color' => $row['category']?->color,
                'icon' => $row['category']?->icon,
                'spent_minor' => $row['spent_minor'],
                'entries' => $row['entries'],
            ], $this->budgets->unbudgetedForMonth($user, $month)),
            'budget_totals' => $this->budgets->totalForMonth($user, $month),
            'summary' => $this->reports->monthSummary($user, $month),
            'debt_totals' => $this->debts->totals($user),
            'templates' => $this->templates($user),
            'unread_notifications' => $user->unreadNotifications()->count(),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /** The two-tap entries: what this user actually spends, most often first. */
    private function templates($user): array
    {
        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereNotNull('category_id')
            ->whereDate('occurred_on', '>=', now()->subDays(60)->toDateString())
            ->selectRaw('category_id, amount_minor, currency_code, COUNT(*) as uses')
            ->groupBy('category_id', 'amount_minor', 'currency_code')
            ->orderByDesc('uses')
            ->limit(6)
            ->get();

        $categories = $user->categories->keyBy('id');

        return $rows->map(function ($row) use ($categories) {
            $category = $categories->get($row->category_id);

            return [
                'category_id' => $row->category_id,
                'name' => $category?->label() ?? '',
                'color' => $category?->color ?? '#2DD4BF',
                'amount_minor' => (int) $row->amount_minor,
                'currency_code' => $row->currency_code,
                'uses' => (int) $row->uses,
            ];
        })->filter(fn ($row) => $row['name'] !== '')->values()->all();
    }

    private function currencies($user): array
    {
        return Currency::query()->where('is_active', true)->orderBy('code')->get()->map(fn ($currency) => [
            'code' => $currency->code,
            'name' => $currency->label(),
            'symbol' => $currency->symbol,
            'minor_unit' => $currency->minor_unit,
            'is_base' => strtoupper($currency->code) === strtoupper($user->base_currency),
            'latest_rate' => $this->fx->latestRate($user, $currency->code),
        ])->all();
    }

    private function budgetPayload(array $row): array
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
}
