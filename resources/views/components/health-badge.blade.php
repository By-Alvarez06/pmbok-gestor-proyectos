@props(['status'])

@php
    $styles = [
        'verde' => ['border-emerald-300 bg-emerald-50 text-emerald-950', '●'],
        'ambar' => ['border-amber-300 bg-amber-50 text-amber-950', '▲'],
        'rojo' => ['border-rose-300 bg-rose-50 text-rose-950', '■'],
        'archivado' => ['border-slate-300 bg-slate-100 text-slate-900', '○'],
    ];
    [$style, $icon] = $styles[$status->value];
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold {{ $style }}">
    <span aria-hidden="true">{{ $icon }}</span>{{ $status->label() }}
</span>
