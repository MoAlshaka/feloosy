@extends('layouts.app')

@section('title', __('goals.title'))

@section('content')
    <div class="grid cols-3">
        @forelse($rows as $row)
            <div class="card">
                <div class="row-between">
                    <div>
                        <div class="list-title">{{ $row['goal']->name }}</div>
                        <div class="list-sub">{{ $row['goal']->target_date->translatedFormat('j F Y') }}</div>
                    </div>
                    @if($row['done'])
                        <span class="badge badge-ok">{{ __('goals.done') }}</span>
                    @else
                        <span class="badge">{{ __('goals.days_left', ['days' => $row['days_left']]) }}</span>
                    @endif
                </div>

                <div class="stat-value sm mt-16">{{ money($row['saved_minor']) }}</div>
                <div class="tiny mute">{{ __('common.of') }} {{ money($row['goal']->target_minor) }}</div>

                <div class="mt-16">
                    <x-progress-bar :percent="$row['percent']" state="ok" />
                </div>

                <div class="row-between mt-16">
                    <div>
                        <div class="tiny mute">{{ __('goals.monthly_needed') }}</div>
                        <div class="amount" style="font-size: 13.5px">{{ money($row['monthly_needed_minor']) }}</div>
                    </div>
                    <div class="right">
                        <div class="tiny mute">{{ __('common.percent') }}</div>
                        <div class="amount teal" style="font-size: 13.5px">{{ rtrim(rtrim(number_format($row['percent'], 1, '.', ''), '0'), '.') }}%</div>
                    </div>
                </div>

                <form method="POST" action="{{ route('goals.contribute', $row['goal']->id) }}" class="mt-16">
                    @csrf
                    <div class="inline-form">
                        <div class="field grow">
                            <label>{{ __('goals.add_contribution') }}</label>
                            <input type="text" name="amount" data-amount required placeholder="0.00">
                        </div>
                        <div class="field">
                            <label>{{ __('common.date') }}</label>
                            <input type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="contributed_on" value="{{ \App\Support\Dates::toInput(old('contributed_on', now())) }}" required>
                        </div>
                        <button class="btn btn-soft">{{ __('goals.contribute') }}</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('goals.destroy', $row['goal']->id) }}" data-confirm="{{ __('common.confirm_delete') }}" class="mt-8">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger">{{ __('common.delete') }}</button>
                </form>
            </div>
        @empty
            <div class="card span-2">
                <x-empty-state icon="target" :text="__('goals.empty')" />
            </div>
        @endforelse

        <details class="panel" open>
            <summary><x-icon name="plus" :size="16" /> {{ __('goals.new') }}</summary>
            <div class="panel-body">
                <form method="POST" action="{{ route('goals.store') }}">
                    @csrf
                    <div class="field">
                        <label for="name">{{ __('goals.name') }}</label>
                        <input id="name" type="text" name="name" required>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="target">{{ __('goals.target') }}</label>
                            <input id="target" type="text" name="target" data-amount required placeholder="0.00">
                        </div>
                        <div class="field">
                            <label for="target_date">{{ __('goals.target_date') }}</label>
                            <input id="target_date" type="text" dir="ltr" inputmode="numeric" placeholder="dd/mm/yyyy" data-date name="target_date" required value="{{ \App\Support\Dates::toInput(old('target_date', now()->addMonths(6))) }}">
                        </div>
                    </div>
                    <div class="field">
                        <label for="note">{{ __('common.note') }}</label>
                        <input id="note" type="text" name="note" maxlength="255">
                    </div>
                    <button class="btn btn-primary btn-block">{{ __('common.add') }}</button>
                </form>
            </div>
        </details>
    </div>
@endsection
