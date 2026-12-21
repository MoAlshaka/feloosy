@extends('layouts.app')

@section('title', __('bills.title'))
@section('subtitle', __('bills.hint'))

@section('content')
    <div class="card flush">
        @if($rules->isEmpty())
            <x-empty-state icon="receipt" :text="__('bills.empty')" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th>{{ __('bills.name') }}</th>
                        <th>{{ __('common.category') }}</th>
                        <th>{{ __('bills.frequency') }}</th>
                        <th>{{ __('bills.next_run') }}</th>
                        <th class="num">{{ __('common.amount') }}</th>
                        <th>{{ __('common.status') }}</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rules as $rule)
                        <tr>
                            <td>
                                <div class="list-title">{{ $rule->title }}</div>
                                <div class="list-sub">{{ __('transactions.'.$rule->type) }} · {{ $rule->account?->name }}</div>
                            </td>
                            <td class="muted small">{{ $rule->category?->label() ?? '—' }}</td>
                            <td class="muted small">{{ __('bills.'.$rule->frequency) }} · {{ $rule->due_day }}</td>
                            <td class="nowrap small">{{ $rule->next_run_on->format('Y-m-d') }}</td>
                            <td class="num">{{ money($rule->amount_minor, $rule->currency_code) }}</td>
                            <td>
                                @if($rule->is_active)
                                    <span class="badge badge-ok">{{ __('bills.active') }}</span>
                                @else
                                    <span class="badge">{{ __('common.no') }}</span>
                                @endif
                            </td>
                            <td class="right">
                                <div class="row" style="gap: 6px; justify-content: flex-end">
                                    <form method="POST" action="{{ route('bills.update', $rule->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="title" value="{{ $rule->title }}">
                                        <input type="hidden" name="amount" value="{{ money_input($rule->amount_minor, $rule->currency_code) }}">
                                        <input type="hidden" name="remind_days_before" value="{{ $rule->remind_days_before }}">
                                        <input type="hidden" name="auto_generate" value="{{ $rule->auto_generate ? 1 : 0 }}">
                                        <input type="hidden" name="is_active" value="{{ $rule->is_active ? 0 : 1 }}">
                                        <button class="btn btn-sm btn-ghost">{{ $rule->is_active ? __('common.no') : __('common.yes') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('bills.destroy', $rule->id) }}" data-confirm="{{ __('common.confirm_delete') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <details class="panel mt-16" open>
        <summary><x-icon name="plus" :size="16" /> {{ __('bills.new') }}</summary>
        <div class="panel-body">
            <form method="POST" action="{{ route('bills.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="title">{{ __('bills.name') }}</label>
                        <input id="title" type="text" name="title" required placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: نت البيت' : 'e.g. Home internet' }}">
                    </div>
                    <div class="field">
                        <label for="type">{{ __('bills.type') }}</label>
                        <select id="type" name="type">
                            <option value="expense">{{ __('transactions.expense') }}</option>
                            <option value="income">{{ __('transactions.income') }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="account_id">{{ __('common.account') }}</label>
                        <select id="account_id" name="account_id" required>
                            @foreach($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }} · {{ strtoupper($account->currency_code) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="category_id">{{ __('common.category') }}</label>
                        <select id="category_id" name="category_id">
                            <option value="">{{ __('common.none') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->label() }} ({{ __('transactions.'.$category->type) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="amount">{{ __('common.amount') }}</label>
                        <input id="amount" type="text" name="amount" data-amount required placeholder="0.00">
                    </div>
                    <div class="field">
                        <label for="frequency">{{ __('bills.frequency') }}</label>
                        <select id="frequency" name="frequency">
                            <option value="monthly">{{ __('bills.monthly') }}</option>
                            <option value="weekly">{{ __('bills.weekly') }}</option>
                            <option value="yearly">{{ __('bills.yearly') }}</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="due_day">{{ __('bills.due_day') }}</label>
                        <input id="due_day" type="number" name="due_day" min="1" max="31" value="1" required>
                    </div>
                    <div class="field">
                        <label for="starts_on">{{ __('bills.starts_on') }}</label>
                        <input id="starts_on" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="starts_on" value="{{ \App\Support\Dates::toInput(old('starts_on', now())) }}" required>
                    </div>
                    <div class="field">
                        <label for="remind_days_before">{{ __('bills.remind_before') }} ({{ __('bills.days') }})</label>
                        <input id="remind_days_before" type="number" name="remind_days_before" min="0" max="30" value="2">
                    </div>
                    <div class="field" style="justify-content: flex-end">
                        <label class="check">
                            <input type="checkbox" name="auto_generate" value="1" checked>
                            {{ __('bills.auto_generate') }}
                        </label>
                    </div>
                </div>
                <button class="btn btn-primary">{{ __('common.add') }}</button>
            </form>
        </div>
    </details>
@endsection
