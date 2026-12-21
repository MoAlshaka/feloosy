<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct(
        private readonly AccountService $accounts,
        private readonly ReportService $reports,
    ) {}

    public function dashboard(Request $request)
    {
        $search = trim((string) $request->input('q'));

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->withCount(['accounts', 'transactions'])
            ->orderByDesc('last_active_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.dashboard', [
            'users' => $users,
            'search' => $search,
            'stats' => [
                'users' => User::query()->count(),
                'active_users' => User::query()->where('status', 'active')->count(),
                'transactions' => Transaction::query()->count(),
                'accounts' => Account::query()->count(),
                'active_last_7' => User::query()->where('last_active_at', '>=', now()->subDays(7))->count(),
                'suspended' => User::query()->where('status', 'suspended')->count(),
            ],
        ]);
    }

    public function show(Request $request, int $id)
    {
        $user = User::query()->withCount(['accounts', 'transactions', 'budgets', 'goals', 'debts'])->findOrFail($id);
        $month = now()->startOfMonth();

        return view('admin.user', [
            'user' => $user,
            'accounts' => $user->accounts()->withCount('transactions')->get(),
            'balances' => $this->accounts->balancesFor($user),
            'summary' => $this->reports->monthSummary($user, $month),
            'transactions' => $user->transactions()->with(['account', 'category'])->orderByDesc('occurred_on')->limit(15)->get(),
            'budgets' => $user->budgets()->with('category')->whereDate('month', $month->toDateString())->get(),
            'pushLog' => \App\Models\PushLog::query()->where('user_id', $user->id)->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::query()->findOrFail($id);
        $data = $request->validate([
            'plan' => ['required', 'string', 'max:32'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $user->update($data);

        return back()->with('status', __('admin.updated', ['name' => $user->name]));
    }
}
