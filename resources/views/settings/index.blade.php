@extends('layouts.app')

@section('title', __('settings.title'))
@section('subtitle', __('settings.counts', ['accounts' => $accountsCount, 'transactions' => $transactionsCount]))

@section('content')
    <div class="grid cols-2">
        <div class="card">
            <div class="card-head"><div class="card-title">{{ __('settings.profile') }}</div></div>
            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')
                <div class="field">
                    <label for="name">{{ __('common.name') }}</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="base_currency">{{ __('settings.base_currency') }}</label>
                        <select id="base_currency" name="base_currency">
                            @foreach($currencies as $currency)
                                <option value="{{ $currency->code }}" {{ $user->base_currency === $currency->code ? 'selected' : '' }}>
                                    {{ $currency->code }} — {{ $currency->label() }}
                                </option>
                            @endforeach
                        </select>
                        <span class="hint">{{ __('settings.base_currency_hint') }}</span>
                    </div>
                    <div class="field">
                        <label for="locale">{{ __('settings.locale') }}</label>
                        <select id="locale" name="locale">
                            <option value="ar" {{ $user->locale === 'ar' ? 'selected' : '' }}>العربية</option>
                            <option value="en" {{ $user->locale === 'en' ? 'selected' : '' }}>English</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="daily_nudge_time">{{ __('settings.nudge_time') }}</label>
                        <input id="daily_nudge_time" type="time" name="daily_nudge_time" value="{{ old('daily_nudge_time', $user->daily_nudge_time) }}" required>
                    </div>
                    <div class="field">
                        <label for="remind_before_days">{{ __('settings.remind_before') }} ({{ __('bills.days') }})</label>
                        <input id="remind_before_days" type="number" name="remind_before_days" min="0" max="30" value="{{ old('remind_before_days', $user->remind_before_days) }}" required>
                    </div>
                </div>
                <label class="check" style="margin-bottom: 14px">
                    <input type="hidden" name="daily_nudge_enabled" value="0">
                    <input type="checkbox" name="daily_nudge_enabled" value="1" {{ $user->daily_nudge_enabled ? 'checked' : '' }}>
                    {{ __('settings.daily_nudge') }}
                </label>
                <button class="btn btn-primary">{{ __('settings.save') }}</button>
            </form>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card-head"><div class="card-title">{{ __('settings.password') }}</div></div>
                <form method="POST" action="{{ route('settings.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="current_password">{{ __('settings.current_password') }}</label>
                        <input id="current_password" type="password" name="current_password" required dir="ltr">
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="password">{{ __('settings.new_password') }}</label>
                            <input id="password" type="password" name="password" required dir="ltr">
                        </div>
                        <div class="field">
                            <label for="password_confirmation">{{ __('settings.confirm_password') }}</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" required dir="ltr">
                        </div>
                    </div>
                    <button class="btn btn-soft">{{ __('settings.password') }}</button>
                </form>
            </div>

            <div class="card">
                <div class="card-head"><div class="card-title">{{ __('settings.data') }}</div></div>
                <p class="small muted">{{ __('settings.export_hint') }}</p>
                <div class="row wrap mt-16" style="gap: 8px">
                    <a href="{{ route('export.csv') }}" class="btn btn-soft btn-sm">
                        <x-icon name="download" :size="14" /> {{ __('settings.export_csv') }}
                    </a>
                    <a href="{{ route('export.xlsx') }}" class="btn btn-soft btn-sm">
                        <x-icon name="download" :size="14" /> {{ __('settings.export_xlsx') }}
                    </a>
                    <a href="{{ route('export.backup') }}" class="btn btn-ghost btn-sm">
                        <x-icon name="download" :size="14" /> {{ __('settings.backup') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="grid cols-2 mt-16">
        <div class="card">
            <div class="card-head">
                <div>
                    <div class="card-title">{{ __('settings.rates') }}</div>
                    <div class="card-sub">{{ __('settings.rate_hint') }}</div>
                </div>
                <span class="badge badge-primary">{{ $user->base_currency }}</span>
            </div>
            @if($rates->isEmpty())
                <div class="muted small">{{ __('settings.no_rates') }}</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                        <tr>
                            <th>{{ __('common.currency') }}</th>
                            <th class="num">{{ __('settings.rate') }}</th>
                            <th>{{ __('settings.effective_date') }}</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($rates as $rate)
                            <tr>
                                <td><span class="badge">{{ $rate->currency_code }}</span></td>
                                <td class="num">{{ rtrim(rtrim($rate->rate, '0'), '.') }}</td>
                                <td class="small muted">{{ $rate->effective_date->format('Y-m-d') }}</td>
                                <td class="right">
                                    <form method="POST" action="{{ route('settings.rates.destroy', $rate->id) }}" data-confirm="{{ __('common.confirm_delete') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="icon-btn" style="width: 28px; height: 28px" aria-label="{{ __('common.delete') }}">
                                            <x-icon name="x" :size="13" />
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <details class="panel" open>
            <summary><x-icon name="plus" :size="16" /> {{ __('settings.add_rate') }}</summary>
            <div class="panel-body">
                <form method="POST" action="{{ route('settings.rates.store') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="currency_code">{{ __('common.currency') }}</label>
                            <select id="currency_code" name="currency_code">
                                @foreach($currencies as $currency)
                                    @if($currency->code !== $user->base_currency)
                                        <option value="{{ $currency->code }}">{{ $currency->code }} — {{ $currency->label() }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="rate">{{ __('settings.rate') }}</label>
                            <input id="rate" type="text" name="rate" data-amount required placeholder="0.00" dir="ltr">
                        </div>
                        <div class="field">
                            <label for="effective_date">{{ __('settings.effective_date') }}</label>
                            <input id="effective_date" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="effective_date" value="{{ \App\Support\Dates::toInput(old('effective_date', now())) }}" required>
                        </div>
                    </div>
                    <p class="tiny mute" style="margin-bottom: 12px">{{ __('settings.rate_hint') }}</p>
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                </form>
            </div>
        </details>
    </div>
@endsection
