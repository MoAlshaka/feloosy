@props(['rows' => [], 'height' => 190, 'showLegend' => true])
@php
    $rows = array_values($rows);
    $width = 560;
    $padTop = 14;
    $padBottom = 24;
    $padSide = 6;
    $plotHeight = $height - $padTop - $padBottom;
    $count = max(1, count($rows));
    $slot = ($width - $padSide * 2) / $count;
    $barWidth = min(16, max(4, $slot * 0.26));
    $gap = 3;

    $max = 0;
    foreach ($rows as $row) {
        $max = max($max, (int) ($row['income_minor'] ?? 0), (int) ($row['expense_minor'] ?? 0));
    }
    $max = $max > 0 ? $max : 1;
@endphp
@if(count($rows) === 0)
    <x-empty-state icon="chart" :text="__('reports.no_data')" />
@else
    <svg class="chart" viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="xMidYMid meet"
         style="width: 100%; height: auto" role="img" aria-label="{{ __('dashboard.monthly_flow') }}">
        @for($line = 0; $line <= 3; $line++)
            @php $y = $padTop + ($line * $plotHeight / 3); @endphp
            <line class="grid-line" x1="{{ $padSide }}" y1="{{ $y }}" x2="{{ $width - $padSide }}" y2="{{ $y }}" />
        @endfor

        @foreach($rows as $index => $row)
            @php
                $income = (int) ($row['income_minor'] ?? 0);
                $expense = (int) ($row['expense_minor'] ?? 0);
                $inHeight = $income > 0 ? max(2, $income / $max * $plotHeight) : 0;
                $outHeight = $expense > 0 ? max(2, $expense / $max * $plotHeight) : 0;
                $center = $padSide + $index * $slot + $slot / 2;
                $base = $padTop + $plotHeight;
            @endphp
            @if($inHeight > 0)
                <rect class="bar-in" x="{{ $center - $barWidth - $gap / 2 }}" y="{{ $base - $inHeight }}"
                      width="{{ $barWidth }}" height="{{ $inHeight }}" rx="2">
                    <title>{{ ($row['label'] ?? '') }} · {{ __('dashboard.in') }} {{ money($income) }}</title>
                </rect>
            @endif
            @if($outHeight > 0)
                <rect class="bar-out" x="{{ $center + $gap / 2 }}" y="{{ $base - $outHeight }}"
                      width="{{ $barWidth }}" height="{{ $outHeight }}" rx="2">
                    <title>{{ ($row['label'] ?? '') }} · {{ __('dashboard.out') }} {{ money($expense) }}</title>
                </rect>
            @endif
            <text x="{{ $center }}" y="{{ $height - 7 }}" text-anchor="middle">{{ $row['label'] ?? '' }}</text>
        @endforeach
    </svg>
    @if($showLegend)
        <div class="legend">
            <span class="legend-item"><span class="legend-dot" style="background: var(--primary)"></span>{{ __('dashboard.in') }}</span>
            <span class="legend-item"><span class="legend-dot" style="background: #3B4B5E"></span>{{ __('dashboard.out') }}</span>
        </div>
    @endif
@endif
