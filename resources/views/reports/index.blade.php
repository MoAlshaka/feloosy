@extends('layouts.app')

@section('title', __('reports.title'))
@section('subtitle', $month->translatedFormat('F Y'))

@section('actions')
    <form method="GET" action="{{ route('reports.index') }}" class="row" style="gap: 8px">
        <input type="month" name="month" value="{{ $month->format('Y-m') }}" style="width: auto">
        <select name="year" style="width: auto">
            @foreach($years as $option)
                <option value="{{ $option }}" {{ (int) $year === (int) $option ? 'selected' : '' }}>{{ $option }}</option>
            @endforeach
        </select>
        <button class="btn btn-soft btn-sm">{{ __('common.apply') }}</button>
    </form>
@endsection

@section('content')
    @php $current = $overview['current']; $previous = $overview['previous']; @endphp

    <div class="grid cols-4">
        <div class="card">
            <div class="stat-label">{{ __('dashboard.in') }}</div>
            <div class="stat-value sm pos">{{ money($current['income_minor']) }}</div>
            <div class="tiny mute mt-8">
                @if($overview['income_change'] !== null)
                    {{ $overview['income_change'] > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($overview['income_change'], 1, '.', ''), '0'), '.') }}% {{ __('reports.change') }}
                @else — @endif
            </div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.out') }}</div>
            <div class="stat-value sm neg">{{ money($current['expense_minor']) }}</div>
            <div class="tiny mute mt-8">
                @if($overview['expense_change'] !== null)
                    {{ $overview['expense_change'] > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($overview['expense_change'], 1, '.', ''), '0'), '.') }}% {{ __('reports.change') }}
                @else — @endif
            </div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('dashboard.net') }}</div>
            <div class="stat-value sm {{ $current['net_minor'] >= 0 ? 'pos' : 'neg' }}">{{ money($current['net_minor']) }}</div>
            <div class="tiny mute mt-8">{{ __('common.previous_month') }}: {{ money($previous['net_minor']) }}</div>
        </div>
        <div class="card">
            <div class="stat-label">{{ __('reports.savings_rate') }}</div>
            <div class="stat-value sm">{{ rtrim(rtrim(number_format($current['savings_rate'], 1, '.', ''), '0'), '.') }}%</div>
            <div class="tiny mute mt-8">{{ __('reports.entries', ['count' => $current['income_count'] + $current['expense_count']]) }}</div>
        </div>
    </div>

    <div class="grid cols-2 mt-16">
        <div class="card">
            <div class="card-head">
                <div class="card-title">{{ __('reports.top_categories') }}</div>
                <span class="badge">{{ $month->translatedFormat('F') }}</span>
            </div>
            <x-chart.donut :rows="$topCategories" />
        </div>

        <div class="card">
            <div class="card-head">
                <div class="card-title">{{ __('reports.monthly_series') }} {{ $year }}</div>
                <span class="badge">{{ __('reports.income_vs_expense') }}</span>
            </div>
            <x-chart.bars :rows="$series" :height="240" />
        </div>
    </div>

    <div class="grid cols-2 mt-16">
        <div class="card">
            <div class="card-head"><div class="card-title">{{ __('reports.by_account') }}</div></div>
            @if(count($byAccount) === 0)
                <x-empty-state icon="wallet" :text="__('reports.no_data')" />
            @else
                <div class="stack" style="gap: 14px">
                    @foreach($byAccount as $row)
                        <div>
                            <div class="row-between" style="margin-bottom: 6px">
                                <span class="list-title">{{ $row['name'] }}</span>
                                <span class="amount" style="font-size: 13px">{{ money($row['total_minor']) }}</span>
                            </div>
                            <x-progress-bar :percent="$row['percent']" state="ok" thin />
                            <div class="tiny mute mt-8">{{ __('reports.entries', ['count' => $row['entries']]) }} · {{ rtrim(rtrim(number_format($row['percent'], 1, '.', ''), '0'), '.') }}%</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-head"><div class="card-title">{{ __('reports.top_income') }}</div></div>
            @if(count($topIncome) === 0)
                <x-empty-state icon="trend-up" :text="__('reports.no_data')" />
            @else
                <div class="list">
                    @foreach($topIncome as $row)
                        <div class="list-item">
                            <span class="legend-dot" style="background: {{ $row['color'] }}"></span>
                            <div class="grow"><div class="list-title">{{ $row['name'] }}</div></div>
                            <div class="right">
                                <div class="amount pos" style="font-size: 13px">{{ money($row['total_minor']) }}</div>
                                <div class="tiny mute">{{ rtrim(rtrim(number_format($row['percent'], 1, '.', ''), '0'), '.') }}%</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card flush mt-16">
        <div class="row-between" style="padding: 16px 18px 10px">
            <div class="card-title">{{ __('reports.yearly_total') }} {{ $year }}</div>
            <div class="row" style="gap: 14px">
                <span class="small pos">{{ __('dashboard.in') }}: {{ money($yearly['income_minor']) }}</span>
                <span class="small neg">{{ __('dashboard.out') }}: {{ money($yearly['expense_minor']) }}</span>
                <span class="small {{ $yearly['net_minor'] >= 0 ? 'teal' : 'neg' }}">{{ __('dashboard.net') }}: {{ money($yearly['net_minor']) }}</span>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>{{ __('common.month') }}</th>
                    <th class="num">{{ __('dashboard.in') }}</th>
                    <th class="num">{{ __('dashboard.out') }}</th>
                    <th class="num">{{ __('dashboard.net') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($series as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="num pos">{{ money($row['income_minor']) }}</td>
                        <td class="num neg">{{ money($row['expense_minor']) }}</td>
                        <td class="num {{ $row['net_minor'] >= 0 ? '' : 'neg' }}">{{ money($row['net_minor']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
