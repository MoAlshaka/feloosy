@extends('layouts.app')

@section('title', __('transactions.title'))

@section('actions')
    <a href="{{ route('transactions.create') }}" class="btn btn-primary">
        <x-icon name="plus" :size="16" /> {{ __('transactions.new') }}
    </a>
@endsection

@section('content')
    <div class="grid cols-3">
        <div class="card">
            <div class="stat-label"><x-icon name="trend-up" :size="14" /> {{ __('dashboard.in') }}</div>
            <div class="stat-value sm pos">{{ money($totals['income']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label"><x-icon name="trend-down" :size="14" /> {{ __('dashboard.out') }}</div>
            <div class="stat-value sm neg">{{ money($totals['expense']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.net') }}</div>
            <div class="stat-value sm {{ $totals['income'] - $totals['expense'] >= 0 ? 'pos' : 'neg' }}">
                {{ money($totals['income'] - $totals['expense']) }}
            </div>
        </div>
    </div>

    <div class="card mt-16">
        <form method="GET" action="{{ route('transactions.index') }}">
            <div class="inline-form">
                <div class="field" style="min-width: 140px">
                    <label for="from">{{ __('common.from') }}</label>
                    <input id="from" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="from" value="{{ \App\Support\Dates::toInput($filters['from'] ?? '') }}">
                </div>
                <div class="field" style="min-width: 140px">
                    <label for="to">{{ __('common.to') }}</label>
                    <input id="to" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="to" value="{{ \App\Support\Dates::toInput($filters['to'] ?? '') }}">
                </div>
                <div class="field" style="min-width: 130px">
                    <label for="type">{{ __('common.type') }}</label>
                    <select id="type" name="type">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach(['income', 'expense', 'transfer'] as $type)
                            <option value="{{ $type }}" {{ ($filters['type'] ?? '') === $type ? 'selected' : '' }}>{{ __('transactions.'.$type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field" style="min-width: 150px">
                    <label for="account_id">{{ __('common.account') }}</label>
                    <select id="account_id" name="account_id">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}" {{ (string) ($filters['account_id'] ?? '') === (string) $account->id ? 'selected' : '' }}>{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field" style="min-width: 150px">
                    <label for="category_id">{{ __('common.category') }}</label>
                    <select id="category_id" name="category_id">
                        <option value="">{{ __('common.all') }}</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ (string) ($filters['category_id'] ?? '') === (string) $category->id ? 'selected' : '' }}>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field grow" style="min-width: 160px">
                    <label for="q">{{ __('common.search') }}</label>
                    <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('transactions.search_placeholder') }}">
                </div>
                <button type="submit" class="btn btn-soft">{{ __('common.apply') }}</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>

    <div class="card flush mt-16">
        @if($transactions->isEmpty())
            <x-empty-state icon="list" :text="__('transactions.empty')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('common.details') }}</th>
                        <th>{{ __('common.category') }}</th>
                        <th>{{ __('common.account') }}</th>
                        <th>{{ __('common.date') }}</th>
                        <th class="num">{{ __('common.amount') }}</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($transactions as $transaction)
                        <tr>
                            <td>
                                <div class="row" style="gap: 9px">
                                    <span class="tx-icon" style="color: {{ $transaction->category?->color ?? 'var(--primary)' }}; background: {{ $transaction->category?->color ?? '#2DD4BF' }}1A">
                                        <x-icon :name="$transaction->category?->icon ?? ($transaction->type === 'transfer' ? 'transfer' : 'coins')" :size="15" />
                                    </span>
                                    <div>
                                        <div class="list-title">
                                            @if($transaction->type === 'transfer')
                                                {{ $transaction->account?->name }} → {{ $transaction->transferAccount?->name }}
                                            @else
                                                {{ $transaction->note ?: __('transactions.'.$transaction->type) }}
                                            @endif
                                        </div>
                                        @if($transaction->recurring_rule_id)
                                            <span class="badge badge-gold tiny">{{ __('transactions.recurring') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="muted small">
                                {{ $transaction->category?->label() ?? ($transaction->type === 'transfer' ? __('transactions.transfer') : __('transactions.uncategorized')) }}
                            </td>
                            <td class="muted small">{{ $transaction->account?->name }}</td>
                            <td class="muted small nowrap">{{ $transaction->occurred_on->format('Y-m-d') }}</td>
                            <td class="num nowrap">
                                @php
                                    $sign = $transaction->type === 'income' ? '+' : ($transaction->type === 'expense' ? '−' : '');
                                    $tone = $transaction->type === 'income' ? 'pos' : ($transaction->type === 'expense' ? 'neg' : 'muted');
                                @endphp
                                <span class="amount {{ $tone }}">{{ $sign }}{{ money($transaction->amount_minor, $transaction->currency_code) }}</span>
                                @if($transaction->currency_code !== auth()->user()->base_currency)
                                    <div class="tiny mute">{{ money($transaction->base_amount_minor) }}</div>
                                @endif
                            </td>
                            <td class="right">
                                <a href="{{ route('transactions.edit', $transaction->id) }}" class="btn btn-sm btn-ghost">{{ __('common.edit') }}</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="row-between mt-16 wrap">
        <div class="small muted">{{ __('transactions.count', ['count' => $transactions->total()]) }}</div>
        <div class="row" style="gap: 8px">
            <a href="{{ route('export.csv', request()->query()) }}" class="btn btn-sm btn-ghost">
                <x-icon name="download" :size="14" /> CSV
            </a>
            <a href="{{ route('export.xlsx', request()->query()) }}" class="btn btn-sm btn-ghost">
                <x-icon name="download" :size="14" /> Excel
            </a>
        </div>
    </div>

    {{ $transactions->links('partials.pagination') }}
@endsection
