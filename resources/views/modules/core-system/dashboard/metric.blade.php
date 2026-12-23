@php
    $link = isset($card['route']) && $routes->has($card['route']);
    $tag = $link ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($link) wire:navigate href="{{ route($card['route']) }}" @endif
    @class(['desk-metric', 'desk-panel' => $featured, 'desk-warning' => $card['tone'] === 'warning'])>
    @if ($featured)
        <span class="desk-symbol"><x-icon :name="$card['icon']" /></span>
    @endif
    <span class="desk-label">{{ $card['label'] }}</span>
    <strong @class(['desk-text-value' => ! is_numeric($card['value'])])>{{ $card['value'] }}</strong>
    <small>{{ $card['hint'] }}</small>
</{{ $tag }}>
