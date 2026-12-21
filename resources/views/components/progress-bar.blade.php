@props(['percent' => 0, 'state' => 'ok', 'thin' => false])
@php
    $width = max(0, min(100, (float) $percent));
    $tone = $state === 'over' ? 'danger' : ($state === 'warn' ? 'warn' : '');
@endphp
<div class="progress {{ $thin ? 'thin' : '' }}" role="progressbar" aria-valuenow="{{ round($width) }}" aria-valuemin="0" aria-valuemax="100">
    <span class="{{ $tone }}" style="width: {{ $width }}%"></span>
</div>
