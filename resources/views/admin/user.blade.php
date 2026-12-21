@extends('layouts.app')

@section('title', $user->name)
@section('subtitle', $user->email.' · '.__('admin.readonly_note'))

@section('actions')
    <a href="{{ route('admin.dashboard') }}" class="btn btn-ghost">
        <x-icon name="arrow-{{ is_rtl() ? 'right' : 'left' }}" :size="15" /> {{ __('common.back') }}
    </a>
@endsection

@section('content')
    <div class="grid cols-4">
        <div class="card">
            <div class="stat-label">{{ __('dashboard.balance_total') }}</div>
            <div class="stat-value sm">{{ money(array_sum($balances), $user->base_currency) }}</div>
            <div class="tiny mute mt-8">{{ $user->base_currency }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.in') }} · {{ __('common.this_month') }}</div>
            <div class="stat-value sm pos">{{ money($summary['income_minor'], $user->base_currency) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.out') }} · {{ __('common.this_month') }}</div>
            <div class="stat-value sm neg">{{ money($summary['expense_minor'], $user->base_currency) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('admin.transactions') }}</div>
            <div class="stat-value sm">{{ number_format($user->transactions_count) }}</div>
        </div>
    </div>

    <div class="grid cols-2 mt-16">
        <div class="card">
            <div class="card-head"><div class="card-title">{{ __('admin.user_detail') }}</div></div>
            <form method="POST" action="{{ route('admin.user.update', $user->id) }}">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label for="plan">{{ __('admin.plan') }}</label>
                        <select id="plan" name="plan">
                            @foreach(['free', 'pro', 'business'] as $plan)
                                <option value="{{ $plan }}" {{ $user->plan === $plan ? 'selected' : '' }}>{{ $plan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="status">{{ __('admin.status') }}</label>
                        <select id="status" name="status">
                            <option value="active" {{ $user->status === 'active' ? 'selected' : '' }}>{{ __('admin.active') }}</option>
                            <option value="suspended" {{ $user->status === 'suspended' ? 'selected' : '' }}>{{ __('admin.suspended') }}</option>
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary">{{ __('common.save') }}</button>
            </form>

            <div class="divider"></div>

            <div class="kv"><dt>{{ __('nav.accounts') }}</dt><dd>{{ $user->accounts_count }}</dd></div>
            <div class="kv"><dt>{{ __('nav.budgets') }}</dt><dd>{{ $user->budgets_count }}</dd></div>
            <div class="kv"><dt>{{ __('nav.goals') }}</dt><dd>{{ $user->goals_count }}</dd></div>
            <div class="kv"><dt>{{ __('nav.debts') }}</dt><dd>{{ $user->debts_count }}</dd></div>
            <div class="kv"><dt>{{ __('admin.last_active') }}</dt><dd>{{ $user->last_active_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">{{ __('nav.accounts') }}</div></div>
            <div class="list">
                @foreach($accounts as $account)
                    <div class="list-item">
                        <span class="tx-icon" style="color: {{ $account->color }}; background: {{ $account->color }}1F">
                            <x-icon :name="$account->icon === 'cash' ? 'wallet' : $account->icon" :size="15" />
                        </span>
                        <div class="grow">
                            <div class="list-title">{{ $account->name }}</div>
                            <div class="list-sub">{{ __('accounts.types.'.$account->type) }} · {{ $account->currency_code }}</div>
                        </div>
                        <span class="amount" style="font-size: 13px">{{ money($balances[$account->id] ?? 0, $account->currency_code) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card flush mt-16">
        <div class="card-head" style="padding: 16px 18px 10px"><div class="card-title">{{ __('dashboard.recent') }}</div></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('common.date') }}</th>
                    <th>{{ __('common.type') }}</th>
                    <th>{{ __('common.account') }}</th>
                    <th>{{ __('common.category') }}</th>
                    <th class="num">{{ __('common.amount') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($transactions as $transaction)
                    <tr>
                        <td class="small nowrap">{{ $transaction->occurred_on->format('Y-m-d') }}</td>
                        <td class="small">{{ __('transactions.'.$transaction->type) }}</td>
                        <td class="small muted">{{ $transaction->account?->name }}</td>
                        <td class="small muted">{{ $transaction->category?->label() ?? '—' }}</td>
                        <td class="num">{{ money($transaction->amount_minor, $transaction->currency_code) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($pushLog->isNotEmpty())
        <div class="card mt-16">
            <div class="card-head"><div class="card-title">{{ __('admin.push_log') }}</div></div>
            <div class="list">
                @foreach($pushLog as $log)
                    <div class="list-item">
                        <div class="grow">
                            <div class="list-title">{{ $log->title }}</div>
                            <div class="list-sub">{{ $log->body }}</div>
                        </div>
                        <span class="badge {{ $log->status === 'sent' ? 'badge-ok' : 'badge-warn' }}">{{ $log->status }}</span>
                        <span class="tiny mute">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
