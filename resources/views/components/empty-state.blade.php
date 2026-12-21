@props(['icon' => 'coins', 'title' => null, 'text' => null])
<div class="empty">
    <x-icon :name="$icon" :size="26" />
    @if($title)<div style="color: var(--text); font-weight: 600; margin-bottom: 4px">{{ $title }}</div>@endif
    <div>{{ $text ?? __('common.empty') }}</div>
</div>
