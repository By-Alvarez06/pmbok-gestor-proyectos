@props(['label', 'value', 'status', 'text'])

@php
    $palette = [
        'verde' => 'border-emerald-400 bg-emerald-50 text-emerald-900',
        'ambar' => 'border-amber-400 bg-amber-50 text-amber-950',
        'rojo' => 'border-rose-400 bg-rose-50 text-rose-900',
    ];
    $name = $status === null ? 'No calculable' : \App\Enums\HealthStatus::from($status)->label();
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
    <p class="text-sm text-slate-800">{{ $label }}</p>
    <p class="mt-1 flex flex-wrap items-center gap-3">
        <span class="text-2xl font-bold text-slate-950">{{ $value === null ? '—' : number_format($value, 2) }}</span>
        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $palette[$status] ?? 'border-slate-300 bg-slate-100 text-slate-800' }}">Estado: {{ $name }}</span>
    </p>
    <p class="mt-2 text-sm text-slate-800">{{ $text }}</p>
</div>
