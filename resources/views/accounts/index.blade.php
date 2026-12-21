@extends('layouts.app')

@section('title', __('accounts.title'))
@section('subtitle', __('accounts.total_in_base').': '.money($total['minor']))

@section('actions')
    <a href="{{ route('transactions.create', ['type' => 'transfer']) }}" class="btn btn-soft">
        <x-icon name="transfer" :size="15" /> {{ __('accounts.transfer') }}
    </a>
@endsection

@section('content')
    @if(!empty($total['missing']))
        <div class="flash flash-error">
            <x-icon name="alert" :size="16" />
            <span>{{ __('dashboard.missing_rate') }}: {{ implode(', ', $total['missing']) }}</span>
        </div>
    @endif

    <div class="grid cols-3">
        @forelse($accounts as $account)
            <div class="card">
                <div class="row-between">
                    <div class="row" style="gap: 10px">
                        <span class="tx-icon" style="color: {{ $account->color }}; background: {{ $account->color }}1F">
                            <x-icon :name="$account->icon === 'cash' ? 'wallet' : $account->icon" :size="17" />
                        </span>
                        <div>
                            <div class="list-title">{{ $account->name }}</div>
                            <div class="list-sub">{{ __('accounts.types.'.$account->type) }} · {{ strtoupper($account->currency_code) }}</div>
                        </div>
                    </div>
                    @if($account->is_archived)
                        <span class="badge">{{ __('accounts.archived') }}</span>
                    @endif
                </div>

                <div class="stat-value sm mt-16 {{ ($balances[$account->id] ?? 0) < 0 ? 'neg' : '' }}">
                    {{ money($balances[$account->id] ?? 0, $account->currency_code) }}
                </div>
                <div class="tiny mute">{{ __('accounts.current_balance') }} · {{ __('accounts.transactions_count', ['count' => $account->transactions_count]) }}</div>

                <details class="panel mt-16" style="background: var(--bg-soft)">
                    <summary style="padding: 10px 12px; font-size: 12.5px">{{ __('common.edit') }}</summary>
                    <div class="panel-body" style="padding: 0 12px 12px">
                        <form method="POST" action="{{ route('accounts.update', $account->id) }}">
                            @csrf
                            @method('PUT')
                            <div class="field">
                                <label>{{ __('accounts.name') }}</label>
                                <input type="text" name="name" value="{{ $account->name }}" required>
                            </div>
                            <div class="form-grid">
                                <div class="field">
                                    <label>{{ __('accounts.type') }}</label>
                                    <select name="type">
                                        @foreach(\App\Models\Account::TYPES as $type)
                                            <option value="{{ $type }}" {{ $account->type === $type ? 'selected' : '' }}>{{ __('accounts.types.'.$type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label>{{ __('accounts.opening_balance') }}</label>
                                    <input type="text" name="opening_balance" data-amount value="{{ money_input($account->opening_balance_minor, $account->currency_code) }}">
                                </div>
                            </div>
                            <label class="check" style="margin-bottom: 10px">
                                <input type="hidden" name="is_archived" value="0">
                                <input type="checkbox" name="is_archived" value="1" {{ $account->is_archived ? 'checked' : '' }}>
                                {{ __('accounts.archive') }}
                            </label>
                            <div class="row" style="gap: 8px">
                                <button class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('accounts.destroy', $account->id) }}" data-confirm="{{ __('common.confirm_delete') }}" class="mt-8">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">{{ __('common.delete') }}</button>
                        </form>
                    </div>
                </details>
            </div>
        @empty
            <div class="card span-2">
                <x-empty-state icon="wallet" :text="__('accounts.empty')" />
            </div>
        @endforelse

        <details class="panel">
            <summary><x-icon name="plus" :size="16" /> {{ __('accounts.new') }}</summary>
            <div class="panel-body">
                <form method="POST" action="{{ route('accounts.store') }}">
                    @csrf
                    <div class="field">
                        <label for="name">{{ __('accounts.name') }}</label>
                        <input id="name" type="text" name="name" required placeholder="{{ app()->getLocale() === 'ar' ? 'مثال: بنك مصر' : 'e.g. Bank account' }}">
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="type">{{ __('accounts.type') }}</label>
                            <select id="type" name="type">
                                @foreach(\App\Models\Account::TYPES as $type)
                                    <option value="{{ $type }}">{{ __('accounts.types.'.$type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="currency_code">{{ __('accounts.currency') }}</label>
                            <select id="currency_code" name="currency_code">
                                @foreach($currencies as $code)
                                    <option value="{{ $code }}" {{ $code === auth()->user()->base_currency ? 'selected' : '' }}>{{ $code }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="opening_balance">{{ __('accounts.opening_balance') }}</label>
                        <input id="opening_balance" type="text" name="opening_balance" data-amount placeholder="0.00">
                        <span class="hint">{{ __('accounts.currency_hint') }}</span>
                    </div>
                    <button class="btn btn-primary btn-block">{{ __('common.add') }}</button>
                </form>
            </div>
        </details>
    </div>
@endsection
