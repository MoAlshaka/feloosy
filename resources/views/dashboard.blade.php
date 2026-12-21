@extends('layouts.app')

@section('title', __('dashboard.title'))
@section('subtitle', $month->translatedFormat('F Y'))

@section('content')
    @php
        $base = auth()->user()->base_currency;
        $current = $overview['current'];
        $previous = $overview['previous'];
    @endphp

    <div class="grid cols-3">
        <div class="card hero span-2">
            <div class="row-between wrap">
                <div>
                    <div class="stat-label">
                        <x-icon name="wallet" :size="15" /> {{ __('dashboard.balance_total') }}
                    </div>
                    <div class="stat-value {{ $totalBalance['minor'] < 0 ? 'neg' : '' }}">{{ money($totalBalance['minor']) }}</div>
                    <div class="stat-sub">{{ __('dashboard.total_balance_hint') }}</div>
                    @if(!empty($totalBalance['missing']))
                        <div class="badge badge-warn mt-8">
                            <x-icon name="alert" :size="12" /> {{ __('dashboard.missing_rate') }}
                        </div>
                    @endif
                </div>
                <div class="row" style="gap: 8px">
                    <a href="{{ route('transactions.create', ['type' => 'expense']) }}" class="btn btn-primary btn-sm">
                        <x-icon name="plus" :size="14" /> {{ __('transactions.expense') }}
                    </a>
                    <a href="{{ route('transactions.create', ['type' => 'income']) }}" class="btn btn-soft btn-sm">
                        <x-icon name="trend-up" :size="14" /> {{ __('transactions.income') }}
                    </a>
                    <a href="{{ route('accounts.index') }}" class="btn btn-ghost btn-sm">
                        <x-icon name="transfer" :size="14" /> {{ __('dashboard.transfer') }}
                    </a>
                </div>
            </div>

            <div class="divider"></div>

            <div class="grid cols-3" style="gap: 10px">
                @forelse($accounts as $account)
                    <div class="row" style="gap: 9px">
                        <span class="tx-icon" style="color: {{ $account->color }}; background: {{ $account->color }}1F">
                            <x-icon :name="$account->icon === 'cash' ? 'wallet' : $account->icon" :size="16" />
                        </span>
                        <div class="grow">
                            <div class="list-title">{{ $account->name }}</div>
                            <div class="tiny mute">{{ strtoupper($account->currency_code) }}</div>
                        </div>
                        <div class="amount {{ ($balances[$account->id] ?? 0) < 0 ? 'neg' : '' }}" style="font-size: 13px">
                            {{ money($balances[$account->id] ?? 0, $account->currency_code) }}
                        </div>
                    </div>
                @empty
                    <div class="muted small">{{ __('accounts.empty') }}</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <div class="card-title">{{ __('dashboard.this_month') }}</div>
                    <div class="card-sub">{{ __('dashboard.compared') }}</div>
                </div>
            </div>
            <div class="stack" style="gap: 14px">
                <div>
                    <div class="row-between">
                        <span class="stat-label"><x-icon name="trend-up" :size="14" /> {{ __('dashboard.in') }}</span>
                        <span class="amount pos">{{ money($current['income_minor']) }}</span>
                    </div>
                    <div class="tiny mute mt-8">
                        @if($overview['income_change'] !== null)
                            {{ $overview['income_change'] > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($overview['income_change'], 1, '.', ''), '0'), '.') }}% {{ __('dashboard.compared') }}
                        @else
                            {{ __('dashboard.compared') }}: {{ money($previous['income_minor']) }}
                        @endif
                    </div>
                </div>
                <div>
                    <div class="row-between">
                        <span class="stat-label"><x-icon name="trend-down" :size="14" /> {{ __('dashboard.out') }}</span>
                        <span class="amount neg">{{ money($current['expense_minor']) }}</span>
                    </div>
                    <div class="tiny mute mt-8">
                        @if($overview['expense_change'] !== null)
                            {{ $overview['expense_change'] > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($overview['expense_change'], 1, '.', ''), '0'), '.') }}% {{ __('dashboard.compared') }}
                        @else
                            {{ __('dashboard.compared') }}: {{ money($previous['expense_minor']) }}
                        @endif
                    </div>
                </div>
                <div class="divider" style="margin: 2px 0"></div>
                <div class="row-between">
                    <span class="stat-label">{{ __('dashboard.net') }}</span>
                    <span class="amount {{ $current['net_minor'] >= 0 ? 'pos' : 'neg' }}" style="font-size: 17px">{{ money($current['net_minor']) }}</span>
                </div>
                <div class="row-between">
                    <span class="stat-label">{{ __('dashboard.savings_rate') }}</span>
                    <span class="badge {{ $current['savings_rate'] >= 20 ? 'badge-ok' : ($current['savings_rate'] > 0 ? 'badge-warn' : 'badge-danger') }}">
                        {{ rtrim(rtrim(number_format($current['savings_rate'], 1, '.', ''), '0'), '.') }}%
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="grid cols-3 mt-16">
        <div class="card">
            <div class="card-head">
                <div class="card-title">{{ __('dashboard.spending_by_category') }}</div>
                <a class="link" href="{{ route('reports.index') }}">{{ __('common.show_all') }}</a>
            </div>
            <x-chart.donut :rows="$topCategories" />
        </div>

        <div class="card">
            <div class="card-head">
                <div>
                    <div class="card-title">{{ __('dashboard.monthly_flow') }}</div>
                    <div class="card-sub">{{ $month->year }}</div>
                </div>
            </div>
            <x-chart.bars :rows="$series" :height="240" />
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">{{ __('dashboard.budgets') }}</div>
                <a class="link" href="{{ route('budgets.index') }}">{{ __('common.show_all') }}</a>
            </div>
            @if(count($budgetRows) === 0)
                <div class="empty">
                    <div>{{ __('dashboard.no_budgets') }}</div>
                    <a class="btn btn-sm btn-soft mt-8" href="{{ route('budgets.index') }}">{{ __('dashboard.set_budget') }}</a>
                </div>
            @else
                <div class="stack" style="gap: 13px">
                    @foreach(array_slice($budgetRows, 0, 4) as $row)
                        <div>
                            <div class="row-between" style="margin-bottom: 6px">
                                <span class="list-title">{{ $row['budget']->category?->label() }}</span>
                                <span class="tiny mute">{{ money($row['spent_minor']) }} / {{ money($row['budget']->amount_minor) }}</span>
                            </div>
                            <x-progress-bar :percent="$row['percent']" :state="$row['state']" thin />
                        </div>
                    @endforeach
                    <div class="row-between small muted">
                        <span>{{ __('budgets.total_spent') }}: {{ money($budgetTotals['spent_minor']) }}</span>
                        <span>{{ __('budgets.total_planned') }}: {{ money($budgetTotals['planned_minor']) }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="grid cols-3 mt-16">
        <div class="card flush span-2">
            <div class="row-between" style="padding: 16px 18px 10px">
                <div class="card-title">{{ __('dashboard.recent') }}</div>
                <a class="link" href="{{ route('transactions.index') }}">{{ __('common.show_all') }}</a>
            </div>
            @if($recent->isEmpty())
                <x-empty-state icon="list" :text="__('dashboard.no_transactions')" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <tbody>
                        @foreach($recent as $transaction)
                            <tr>
                                <td style="width: 44px">
                                    <span class="tx-icon" style="color: {{ $transaction->category?->color ?? 'var(--primary)' }}; background: {{ $transaction->category?->color ?? '#2DD4BF' }}1A">
                                        <x-icon :name="$transaction->category?->icon ?? ($transaction->type === 'transfer' ? 'transfer' : 'coins')" :size="15" />
                                    </span>
                                </td>
                                <td>
                                    <div class="list-title">
                                        {{ $transaction->type === 'transfer'
                                            ? ($transaction->account?->name.' → '.$transaction->transferAccount?->name)
                                            : ($transaction->category?->label() ?? __('transactions.uncategorized')) }}
                                    </div>
                                    <div class="list-sub">
                                        {{ $transaction->occurred_on->translatedFormat('j M') }}
                                        @if($transaction->note) · {{ $transaction->note }} @endif
                                    </div>
                                </td>
                                <td class="num nowrap">
                                    @php
                                        $sign = $transaction->type === 'income' ? '+' : ($transaction->type === 'expense' ? '−' : '');
                                        $tone = $transaction->type === 'income' ? 'pos' : ($transaction->type === 'expense' ? 'neg' : 'muted');
                                    @endphp
                                    <span class="amount {{ $tone }}">{{ $sign }}{{ money($transaction->amount_minor, $transaction->currency_code) }}</span>
                                    @if($transaction->currency_code !== $base)
                                        <div class="tiny mute">{{ money($transaction->base_amount_minor) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <div class="card-title">{{ __('dashboard.upcoming_bills') }}</div>
                    <a class="link" href="{{ route('bills.index') }}">{{ __('common.view') }}</a>
                </div>
                @if($upcoming->isEmpty())
                    <div class="muted small">{{ __('dashboard.no_bills') }}</div>
                @else
                    <div class="list">
                        @foreach($upcoming->take(4) as $rule)
                            <div class="list-item">
                                <span class="tx-icon"><x-icon name="receipt" :size="15" /></span>
                                <div class="grow">
                                    <div class="list-title">{{ $rule->title }}</div>
                                    <div class="list-sub">{{ $rule->next_run_on->translatedFormat('j F') }}</div>
                                </div>
                                <span class="amount" style="font-size: 13px">{{ money($rule->amount_minor, $rule->currency_code) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-head">
                    <div class="card-title">{{ __('dashboard.debts') }}</div>
                    <a class="link" href="{{ route('debts.index') }}">{{ __('common.view') }}</a>
                </div>
                <div class="kv"><dt>{{ __('dashboard.owed_by_me') }}</dt><dd class="neg">{{ money($debtTotals['owed_by_me_minor']) }}</dd></div>
                <div class="kv"><dt>{{ __('dashboard.owed_to_me') }}</dt><dd class="pos">{{ money($debtTotals['owed_to_me_minor']) }}</dd></div>
                @if($debtTotals['overdue_count'] > 0)
                    <div class="badge badge-danger mt-8">{{ $debtTotals['overdue_count'] }} {{ __('debts.overdue') }}</div>
                @endif
            </div>

            @if(count($goals) > 0)
                <div class="card">
                    <div class="card-head">
                        <div class="card-title">{{ __('dashboard.goals') }}</div>
                        <a class="link" href="{{ route('goals.index') }}">{{ __('common.view') }}</a>
                    </div>
                    <div class="stack" style="gap: 12px">
                        @foreach(array_slice($goals, 0, 2) as $goal)
                            <div>
                                <div class="row-between" style="margin-bottom: 6px">
                                    <span class="list-title">{{ $goal['goal']->name }}</span>
                                    <span class="tiny mute">{{ money($goal['saved_minor']) }} / {{ money($goal['goal']->target_minor) }}</span>
                                </div>
                                <x-progress-bar :percent="$goal['percent']" state="ok" thin />
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
