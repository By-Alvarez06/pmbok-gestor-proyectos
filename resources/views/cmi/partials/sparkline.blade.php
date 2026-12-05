@php
    $values = array_column($series, 'value');
    $min = min($values);
    $max = max($values);
    $range = ($max - $min) ?: 1;
    $count = count($values);
    $points = collect($values)->map(fn ($v, $i) => round(4 + ($count > 1 ? $i * 112 / ($count - 1) : 56), 1).','.round(24 - ($v - $min) / $range * 20, 1))->implode(' ');
@endphp
<svg role="img" aria-label="Tendencia de {{ $name }}: {{ $trend }}" viewBox="0 0 120 28" class="h-7 w-28 text-blue-900" focusable="false">
    <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
</svg>
