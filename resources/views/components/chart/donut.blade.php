@props(['rows' => [], 'caption' => null])
@php
    $rows = array_values(array_filter($rows, fn ($row) => ($row['total_minor'] ?? 0) > 0));
    $sum = array_sum(array_map(fn ($row) => (int) $row['total_minor'], $rows));
    $circumference = 2 * M_PI * 40;
    $offset = 0.0;
@endphp
@if(count($rows) === 0)
    <x-empty-state icon="chart" :text="__('reports.no_data')" />
@else
    <div class="donut-wrap">
        <svg viewBox="0 0 100 100" width="156" height="156" role="img" aria-label="{{ __('dashboard.spending_by_category') }}">
            <circle cx="50" cy="50" r="40" fill="none" stroke="var(--surface-3)" stroke-width="13" />
            @foreach($rows as $row)
                @php
                    $fraction = $sum > 0 ? ((int) $row['total_minor'] / $sum) : 0;
                    $length = $fraction * $circumference;
                    $visible = max(0, $length - 2);
                    $dash = $visible.' '.($circumference - $visible);
                @endphp
                <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $row['color'] }}" stroke-width="13"
                        stroke-dasharray="{{ $dash }}" stroke-dashoffset="{{ -$offset }}"
                        transform="rotate(-90 50 50)" stroke-linecap="butt" />
                @php $offset += $length; @endphp
            @endforeach
            <text x="50" y="50" text-anchor="middle" class="donut-center">{{ $caption ?? money_compact($sum) }}</text>
            <text x="50" y="60" text-anchor="middle" class="donut-sub">{{ __('common.total') }}</text>
        </svg>
        <div class="grow" style="min-width: 180px">
            <div class="list">
                @foreach($rows as $row)
                    <div class="list-item" style="padding: 6px 0">
                        <span class="legend-dot" style="background: {{ $row['color'] }}"></span>
                        <div class="grow">
                            <div class="list-title">{{ $row['name'] }}</div>
                        </div>
                        <div class="right">
                            <div class="amount" style="font-size: 12.5px">{{ money($row['total_minor']) }}</div>
                            <div class="tiny mute">{{ rtrim(rtrim(number_format($row['percent'], 1, '.', ''), '0'), '.') }}%</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
