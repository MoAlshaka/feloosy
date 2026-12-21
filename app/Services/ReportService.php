<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Currency;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(private readonly AccountService $accounts) {}

    /** Income, expense and net for a range, in the base currency. Transfers are excluded. */
    public function summary(User $user, string $from, string $to): array
    {
        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereIn('type', ['income', 'expense'])
            ->whereBetween('occurred_on', [$from, $to])
            ->selectRaw('type, SUM(base_amount_minor) as total, COUNT(*) as entries')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $income = (int) ($rows['income']->total ?? 0);
        $expense = (int) ($rows['expense']->total ?? 0);

        return [
            'from' => $from,
            'to' => $to,
            'income_minor' => $income,
            'expense_minor' => $expense,
            'net_minor' => $income - $expense,
            'income_count' => (int) ($rows['income']->entries ?? 0),
            'expense_count' => (int) ($rows['expense']->entries ?? 0),
            'savings_rate' => $income > 0 ? round(($income - $expense) / $income * 100, 1) : 0.0,
        ];
    }

    public function monthSummary(User $user, CarbonInterface $month): array
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'));

        return $this->summary($user, $start->toDateString(), $start->endOfMonth()->toDateString());
    }

    /** This month against last month, with the change in percent. */
    public function monthOverMonth(User $user, CarbonInterface $month): array
    {
        $current = CarbonImmutable::parse($month->format('Y-m-01'));
        $previous = $current->subMonthNoOverflow();

        $now = $this->monthSummary($user, $current);
        $before = $this->monthSummary($user, $previous);

        return [
            'current' => $now,
            'previous' => $before,
            'income_change' => $this->change($now['income_minor'], $before['income_minor']),
            'expense_change' => $this->change($now['expense_minor'], $before['expense_minor']),
            'net_change' => $this->change($now['net_minor'], $before['net_minor']),
        ];
    }

    private function change(int $now, int $before): ?float
    {
        if ($before === 0) {
            return $now === 0 ? 0.0 : null;
        }

        return round(($now - $before) / abs($before) * 100, 1);
    }

    /** Top spending categories for a range, base currency. */
    public function topCategories(User $user, string $from, string $to, int $limit = 6, string $type = 'expense'): array
    {
        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', $type)
            ->whereBetween('occurred_on', [$from, $to])
            ->selectRaw('category_id, SUM(base_amount_minor) as total, COUNT(*) as entries')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $categories = Category::query()
            ->whereIn('id', $rows->pluck('category_id')->filter())
            ->get()
            ->keyBy('id');

        $total = (int) $rows->sum('total');

        return $rows->map(function ($row) use ($categories, $total) {
            $category = $categories[$row->category_id] ?? null;

            return [
                'category_id' => $row->category_id,
                'name' => $category?->label() ?? __('transactions.uncategorized'),
                'color' => $category?->color ?? '#5B6B7C',
                'icon' => $category?->icon ?? 'tag',
                'total_minor' => (int) $row->total,
                'entries' => (int) $row->entries,
                'percent' => $total > 0 ? round($row->total / $total * 100, 1) : 0.0,
            ];
        })->all();
    }

    /** Spending per account for a range, valued in the base currency. */
    public function byAccount(User $user, string $from, string $to): array
    {
        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('occurred_on', [$from, $to])
            ->selectRaw('account_id, SUM(base_amount_minor) as total, COUNT(*) as entries')
            ->groupBy('account_id')
            ->orderByDesc('total')
            ->get();

        $accounts = $user->accounts->keyBy('id');
        $total = (int) $rows->sum('total');

        return $rows->map(function ($row) use ($accounts, $total) {
            $account = $accounts[$row->account_id] ?? null;

            return [
                'account_id' => $row->account_id,
                'name' => $account?->name ?? '—',
                'type' => $account?->type,
                'color' => $account?->color ?? '#5B6B7C',
                'total_minor' => (int) $row->total,
                'entries' => (int) $row->entries,
                'percent' => $total > 0 ? round($row->total / $total * 100, 1) : 0.0,
            ];
        })->all();
    }

    /** Twelve months of income and expense for a year. */
    public function monthlySeries(User $user, int $year): array
    {
        // Each driver spells "month of a date" differently; Postgres has neither
        // strftime nor MONTH().
        $monthExpression = match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%m', occurred_on)",
            'pgsql' => 'EXTRACT(MONTH FROM occurred_on)',
            default => 'MONTH(occurred_on)',
        };

        $rows = DB::table('transactions')
            ->where('user_id', $user->id)
            ->whereIn('type', ['income', 'expense'])
            ->whereBetween('occurred_on', ["{$year}-01-01", "{$year}-12-31"])
            ->selectRaw("{$monthExpression} as month_num, type, SUM(base_amount_minor) as total")
            ->groupBy('month_num', 'type')
            ->get();

        $series = [];
        for ($month = 1; $month <= 12; $month++) {
            $key = str_pad((string) $month, 2, '0', STR_PAD_LEFT);
            $series[$month] = [
                'month' => $month,
                'label' => CarbonImmutable::create($year, $month, 1)->translatedFormat('M'),
                'income_minor' => 0,
                'expense_minor' => 0,
                'net_minor' => 0,
            ];
        }

        foreach ($rows as $row) {
            $month = (int) $row->month_num;
            if (! isset($series[$month])) {
                continue;
            }

            if ($row->type === 'income') {
                $series[$month]['income_minor'] = (int) $row->total;
            } else {
                $series[$month]['expense_minor'] = (int) $row->total;
            }
        }

        foreach ($series as $month => $row) {
            $series[$month]['net_minor'] = $row['income_minor'] - $row['expense_minor'];
        }

        return array_values($series);
    }

    public function yearlyTotals(User $user, int $year): array
    {
        $totals = $this->summary($user, "{$year}-01-01", "{$year}-12-31");
        $totals['year'] = $year;
        $totals['months'] = $this->monthlySeries($user, $year);

        return $totals;
    }
}
