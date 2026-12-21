@extends('layouts.app')

@section('title', __('debts.title'))

@section('content')
    <div class="grid cols-4">
        <div class="card">
            <div class="stat-label">{{ __('dashboard.owed_by_me') }}</div>
            <div class="stat-value sm neg">{{ money($totals['owed_by_me_minor']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.owed_to_me') }}</div>
            <div class="stat-value sm pos">{{ money($totals['owed_to_me_minor']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('debts.installments_left') }}</div>
            <div class="stat-value sm">{{ $totals['installments_left'] }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('debts.overdue_count') }}</div>
            <div class="stat-value sm {{ $totals['overdue_count'] > 0 ? 'neg' : '' }}">{{ $totals['overdue_count'] }}</div>
        </div>
    </div>

    <div class="grid cols-2 mt-16">
        @forelse($rows as $row)
            <div class="card">
                <div class="row-between">
                    <div class="row" style="gap: 10px">
                        <span class="tx-icon" style="color: {{ $row['debt']->direction === 'owed_by_me' ? 'var(--danger)' : 'var(--ok)' }}; background: {{ $row['debt']->direction === 'owed_by_me' ? 'var(--danger-soft)' : 'var(--ok-soft)' }}">
                            <x-icon name="card" :size="16" />
                        </span>
                        <div>
                            <div class="list-title">{{ $row['debt']->counterparty }}</div>
                            <div class="list-sub">
                                {{ __('debts.'.$row['debt']->direction) }}
                                @if($row['overdue'] > 0) · <span class="neg">{{ $row['overdue'] }} {{ __('debts.overdue') }}</span> @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('debts.show', $row['debt']->id) }}" class="btn btn-sm btn-ghost">{{ __('common.details') }}</a>
                </div>

                <div class="row-between mt-16">
                    <div>
                        <div class="tiny mute">{{ __('debts.total') }}</div>
                        <div class="amount">{{ money($row['debt']->total_minor, $row['debt']->currency_code) }}</div>
                    </div>
                    <div class="right">
                        <div class="tiny mute">{{ __('debts.remaining') }}</div>
                        <div class="amount">{{ money($row['remaining_minor'], $row['debt']->currency_code) }}</div>
                    </div>
                </div>

                <div class="mt-16">
                    <x-progress-bar :percent="$row['percent']" state="ok" thin />
                </div>

                @if($row['next_due'])
                    <div class="row-between mt-16 small">
                        <span class="muted">{{ __('debts.next_due') }}: {{ $row['next_due']->due_date->format('Y-m-d') }}</span>
                        <form method="POST" action="{{ route('debts.pay', $row['next_due']->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary">{{ __('debts.mark_paid') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="card">
                <x-empty-state icon="card" :text="__('debts.empty')" />
            </div>
        @endforelse

        <details class="panel" open>
            <summary><x-icon name="plus" :size="16" /> {{ __('debts.new') }}</summary>
            <div class="panel-body">
                <form method="POST" action="{{ route('debts.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="direction">{{ __('debts.direction') }}</label>
                            <select id="direction" name="direction">
                                <option value="owed_by_me">{{ __('debts.owed_by_me') }}</option>
                                <option value="owed_to_me">{{ __('debts.owed_to_me') }}</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="counterparty">{{ __('debts.counterparty') }}</label>
                            <input id="counterparty" type="text" name="counterparty" required>
                        </div>
                        <div class="field">
                            <label for="total">{{ __('debts.total') }}</label>
                            <input id="total" type="text" name="total" data-amount required placeholder="0.00">
                        </div>
                        <div class="field">
                            <label for="currency_code">{{ __('accounts.currency') }}</label>
                            <select id="currency_code" name="currency_code">
                                @foreach($currencies as $code)
                                    <option value="{{ $code }}" {{ $code === auth()->user()->base_currency ? 'selected' : '' }}>{{ $code }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="installments_count">{{ __('debts.installments_count') }}</label>
                            <input id="installments_count" type="number" name="installments_count" min="1" max="120" value="6" required>
                        </div>
                        <div class="field">
                            <label for="first_due_date">{{ __('debts.first_due') }}</label>
                            <input id="first_due_date" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="first_due_date" required value="{{ \App\Support\Dates::toInput(old('first_due_date', now()->addMonthNoOverflow()->startOfMonth())) }}">
                        </div>
                    </div>
                    <div class="field">
                        <label for="note">{{ __('common.note') }}</label>
                        <input id="note" type="text" name="note" maxlength="255">
                    </div>
                    <p class="tiny mute" style="margin-bottom: 12px">{{ __('debts.split_hint') }}</p>
                    <button class="btn btn-primary btn-block">{{ __('common.add') }}</button>
                </form>
            </div>
        </details>
    </div>
@endsection
