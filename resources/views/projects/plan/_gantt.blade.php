@php
    $activities = collect($items)->filter(fn ($a) => ! empty($a['start_date']) && ! empty($a['end_date']));
    $min = $activities->min('start_date');
    $max = $activities->max('end_date');
    $totalDays = $min && $max ? \Carbon\CarbonImmutable::parse($min)->diffInDays(\Carbon\CarbonImmutable::parse($max)) + 1 : 1;
    $names = collect($items)->pluck('name', 'id');
@endphp

@if ($activities->isNotEmpty())
    <section aria-labelledby="gantt-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 id="gantt-titulo" class="text-lg font-semibold text-slate-950">Diagrama de Gantt</h2>
        <p class="text-sm text-slate-700">Del {{ $min }} al {{ $max }} ({{ $totalDays }} {{ $totalDays === 1 ? 'día' : 'días' }}). Las barras son una ayuda visual; las fechas exactas están en la tabla siguiente.</p>
        <ol class="space-y-2">
            @foreach ($activities->sortBy('start_date') as $activity)
                @php
                    $offset = \Carbon\CarbonImmutable::parse($min)->diffInDays(\Carbon\CarbonImmutable::parse($activity['start_date']));
                    $length = \Carbon\CarbonImmutable::parse($activity['start_date'])->diffInDays(\Carbon\CarbonImmutable::parse($activity['end_date'])) + 1;
                    $left = round($offset / $totalDays * 100, 2);
                    $width = max(round($length / $totalDays * 100, 2), 1.5);
                @endphp
                <li class="grid items-center gap-3 sm:grid-cols-[14rem_1fr]">
                    <span class="text-sm font-medium text-slate-950">
                        <span aria-hidden="true">{{ $activity['is_milestone'] ? '◆' : '▬' }}</span>
                        {{ $activity['name'] }}
                        @if ($activity['is_milestone'])<span class="text-slate-700">(Hito)</span>@endif
                    </span>
                    <span class="relative block h-5 rounded bg-slate-100" aria-hidden="true">
                        <span class="absolute inset-y-0 rounded {{ $activity['is_milestone'] ? 'bg-amber-600' : 'bg-blue-800' }}" style="left: {{ $left }}%; width: {{ $width }}%;"></span>
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
@endif
