<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AccountService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AccountService $accounts,
    ) {}

    public function summary(Request $request)
    {
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        return response()->json([
            'month' => $month->format('Y-m'),
            'overview' => $this->reports->monthOverMonth($request->user(), $month),
        ]);
    }

    public function categories(Request $request)
    {
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        return response()->json([
            'month' => $month->format('Y-m'),
            'expense' => $this->reports->topCategories($request->user(), $month->toDateString(), $month->endOfMonth()->toDateString(), 10),
            'income' => $this->reports->topCategories($request->user(), $month->toDateString(), $month->endOfMonth()->toDateString(), 10, 'income'),
        ]);
    }

    public function accounts(Request $request)
    {
        $month = $request->filled('month')
            ? CarbonImmutable::parse($request->string('month').'-01')
            : CarbonImmutable::now()->startOfMonth();

        return response()->json([
            'month' => $month->format('Y-m'),
            'accounts' => $this->reports->byAccount($request->user(), $month->toDateString(), $month->endOfMonth()->toDateString()),
            'balances' => $this->accounts->totalInBase($request->user()),
        ]);
    }

    public function yearly(Request $request)
    {
        $year = (int) $request->input('year', now()->year);

        return response()->json($this->reports->yearlyTotals($request->user(), $year));
    }
}
