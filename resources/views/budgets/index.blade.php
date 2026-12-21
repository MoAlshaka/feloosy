@extends('layouts.app')

@section('title', __('budgets.title'))
@section('subtitle', __('budgets.month_hint'))

@section('actions')
    <div class="month-switch">
        <a href="{{ route('budgets.index', ['month' => $month->copy()->subMonthNoOverflow()->format('Y-m')]) }}" aria-label="{{ __('common.previous_month') }}">
            <x-icon name="chevron-{{ is_rtl() ? 'right' : 'left' }}" :size="15" />
        </a>
        <span class="current">{{ $month->translatedFormat('F Y') }}</span>
        <a href="{{ route('budgets.index', ['month' => $month->copy()->addMonthNoOverflow()->format('Y-m')]) }}" aria-label="{{ __('common.next_month') }}">
            <x-icon name="chevron-{{ is_rtl() ? 'left' : 'right' }}" :size="15" />
        </a>
    </div>
@endsection

@section('content')
    <div class="grid cols-3">
        <div class="card">
            <div class="stat-label">{{ __('budgets.total_planned') }}</div>
            <div class="stat-value sm">{{ money($totals['planned_minor']) }}</div>
            <div class="stat-sub">{{ $totals['count'] }} {{ __('nav.budgets') }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('budgets.spent_in_budgeted') }}</div>
            <div class="stat-value sm {{ $totals['spent_minor'] > $totals['planned_minor'] && $totals['planned_minor'] > 0 ? 'neg' : '' }}">
                {{ money($totals['spent_minor']) }}
            </div>
            <div class="stat-sub">
                {{ __('budgets.unbudgeted') }}: {{ money($totals['unbudgeted_minor']) }}
                · {{ __('budgets.month_total') }}: {{ money($totals['month_spent_minor']) }}
            </div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('common.remaining') }}</div>
            <div class="stat-value sm {{ $totals['remaining_minor'] < 0 ? 'neg' : 'pos' }}">{{ money($totals['remaining_minor']) }}</div>
            <x-progress-bar :percent="$totals['percent']" :state="$totals['percent'] >= 100 ? 'over' : ($totals['percent'] >= 80 ? 'warn' : 'ok')" thin />
        </div>
    </div>

    <div class="card mt-16">
        @if(count($rows) === 0)
            <x-empty-state icon="chart" :text="__('budgets.empty')" />
        @else
            <div class="stack" style="gap: 18px">
                @foreach($rows as $row)
                    <div>
                        <div class="row-between wrap" style="margin-bottom: 8px">
                            <div class="row" style="gap: 9px">
                                <span class="tx-icon" style="color: {{ $row['budget']->category?->color }}; background: {{ $row['budget']->category?->color }}1F">
                                    <x-icon :name="$row['budget']->category?->icon ?? 'tag'" :size="15" />
                                </span>
                                <div>
                                    <div class="list-title">{{ $row['budget']->category?->label() }}</div>
                                    <div class="list-sub">{{ __('budgets.alert_at', ['percent' => $row['budget']->alert_threshold]) }}</div>
                                </div>
                            </div>
                            <div class="row" style="gap: 10px">
                                <span class="badge {{ $row['state'] === 'over' ? 'badge-danger' : ($row['state'] === 'warn' ? 'badge-warn' : 'badge-ok') }}">
                                    {{ __('budgets.'.$row['state']) }}
                                </span>
                                <span class="amount" style="font-size: 13.5px">{{ money($row['spent_minor']) }} / {{ money($row['budget']->amount_minor) }}</span>
                            </div>
                        </div>
                        <x-progress-bar :percent="$row['percent']" :state="$row['state']" />
                        <div class="row-between mt-8">
                            <span class="tiny mute">
                                {{ $row['remaining_minor'] >= 0
                                    ? __('budgets.left', ['amount' => money($row['remaining_minor'])])
                                    : __('budgets.over_by', ['amount' => money(abs($row['remaining_minor']))]) }}
                            </span>
                            <div class="row" style="gap: 6px">
                                <details>
                                    <summary class="btn btn-sm btn-ghost" style="list-style: none">{{ __('common.edit') }}</summary>
                                    <form method="POST" action="{{ route('budgets.update', $row['budget']->id) }}" class="card mt-8" style="padding: 12px">
                                        @csrf
                                        @method('PUT')
                                        <div class="form-grid">
                                            <div class="field">
                                                <label>{{ __('budgets.amount') }}</label>
                                                <input type="text" name="amount" data-amount value="{{ money_input($row['budget']->amount_minor) }}" required>
                                            </div>
                                            <div class="field">
                                                <label>{{ __('budgets.threshold') }} %</label>
                                                <input type="number" name="alert_threshold" min="1" max="100" value="{{ $row['budget']->alert_threshold }}">
                                            </div>
                                        </div>
                                        <button class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('budgets.destroy', $row['budget']->id) }}" data-confirm="{{ __('common.confirm_delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">{{ __('common.delete') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if(count($unbudgeted) > 0)
        <div class="card mt-16">
            <div class="card-head">
                <div>
                    <div class="card-title">{{ __('budgets.unbudgeted_title') }}</div>
                    <div class="card-sub">{{ __('budgets.unbudgeted_hint') }}</div>
                </div>
                <span class="badge badge-warn">{{ money($totals['unbudgeted_minor']) }}</span>
            </div>
            <div class="list">
                @foreach($unbudgeted as $row)
                    <div class="list-item">
                        <span class="tx-icon" style="color: {{ $row['category']?->color ?? 'var(--text-dim)' }}; background: {{ $row['category']?->color ?? '#5B6B7C' }}1F">
                            <x-icon :name="$row['category']?->icon ?? 'tag'" :size="15" />
                        </span>
                        <div class="grow">
                            <div class="list-title">{{ $row['category']?->label() ?? __('transactions.uncategorized') }}</div>
                            <div class="list-sub">{{ __('reports.entries', ['count' => $row['entries']]) }}</div>
                        </div>
                        <span class="amount" style="font-size: 13px">{{ money($row['spent_minor']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid cols-2 mt-16">
        <details class="panel" open>
            <summary><x-icon name="plus" :size="16" /> {{ __('budgets.new') }}</summary>
            <div class="panel-body">
                <form method="POST" action="{{ route('budgets.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="category_id">{{ __('budgets.category') }}</label>
                            <select id="category_id" name="category_id" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="month">{{ __('budgets.month') }}</label>
                            <input id="month" type="month" name="month" value="{{ $month->format('Y-m') }}" required>
                        </div>
                        <div class="field">
                            <label for="amount">{{ __('budgets.amount') }}</label>
                            <input id="amount" type="text" name="amount" data-amount required placeholder="0.00">
                        </div>
                        <div class="field">
                            <label for="alert_threshold">{{ __('budgets.threshold') }} %</label>
                            <input id="alert_threshold" type="number" name="alert_threshold" value="80" min="1" max="100">
                        </div>
                    </div>
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                </form>
            </div>
        </details>

        <div class="card">
            <div class="card-title">{{ __('budgets.copy_last_month') }}</div>
            <p class="small muted mt-8">{{ __('budgets.month_hint') }}</p>
            <form method="POST" action="{{ route('budgets.copy') }}" class="mt-16">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button class="btn btn-soft">
                    <x-icon name="upload" :size="15" /> {{ __('budgets.copy_last_month') }}
                </button>
            </form>
        </div>
    </div>
@endsection
