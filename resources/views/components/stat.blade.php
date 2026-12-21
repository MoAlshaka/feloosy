@props(['label' => '', 'value' => '', 'sub' => null, 'tone' => null, 'icon' => null, 'delta' => null, 'deltaLabel' => null])
<div {{ $attributes->merge(['class' => 'card']) }}>
    <div class="stat-label">
        @if($icon)<x-icon :name="$icon" :size="15" />@endif
        {{ $label }}
    </div>
    <div class="stat-value {{ $tone === 'sm' ? 'sm' : '' }}">{{ $value }}</div>
    <div class="row-between mt-8">
        @if($sub)<div class="stat-sub">{{ $sub }}</div>@endif
        @if($delta !== null)
            <span class="delta {{ $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') }}">
                {{ $delta > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format((float) $delta, 1, '.', ''), '0'), '.') }}%
                @if($deltaLabel)<span class="mute tiny">{{ $deltaLabel }}</span>@endif
            </span>
        @endif
    </div>
</div>
