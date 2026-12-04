@extends('layouts.app')

@section('title', 'Línea base versión '.$number.' · '.$project->name.' | Gestor PMBOK')

@php
    $money = static fn (float|int|string|null $value): string => '$ '.number_format((float) $value, 2);
    $priorities = \App\Enums\PlanSection::PRIORITIES;
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Línea base, versión {{ $number }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                @if ($isCurrent)<span class="inline-flex rounded-full border border-emerald-400 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Vigente</span>@endif
                @if ($change)
                    Creada por la solicitud <a href="{{ route('projects.control.changes.show', [$project, $change]) }}" class="text-blue-900 underline underline-offset-2">{{ $change->title }}</a>.
                @else
                    Congelada al cerrar Planificación.
                @endif
                <a href="{{ route('projects.control.baselines.index', $project) }}" class="text-blue-900 underline underline-offset-2">Volver a las versiones</a>
            </p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        <section aria-labelledby="alcance-titulo" class="space-y-3">
            <h2 id="alcance-titulo" class="text-lg font-semibold text-slate-950">Alcance</h2>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Elementos de alcance de la versión {{ $number }}</caption>
                    <thead class="bg-slate-100 text-slate-900"><tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Código</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Elemento</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Prioridad</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($baseline['scope'] ?? [] as $item)
                            <tr>
                                <td class="px-4 py-3 font-mono text-slate-800">{{ $item['code'] ?: '—' }}</td>
                                <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $item['name'] }}</th>
                                <td class="px-4 py-3 text-slate-800">{{ $priorities[$item['priority'] ?? ''] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-3 text-slate-700">Sin elementos de alcance.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="cronograma-titulo" class="space-y-3">
            <h2 id="cronograma-titulo" class="text-lg font-semibold text-slate-950">Cronograma</h2>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Actividades de la versión {{ $number }}</caption>
                    <thead class="bg-slate-100 text-slate-900"><tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Actividad</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Inicio</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Fin</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Tipo</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($baseline['schedule'] ?? [] as $item)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $item['name'] }}</th>
                                <td class="px-4 py-3 text-slate-800">{{ $item['start_date'] }}</td>
                                <td class="px-4 py-3 text-slate-800">{{ $item['end_date'] }}</td>
                                <td class="px-4 py-3 text-slate-800">{{ ! empty($item['is_milestone']) ? 'Hito' : 'Actividad' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-3 text-slate-700">Sin actividades.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="costo-titulo" class="space-y-3">
            <h2 id="costo-titulo" class="text-lg font-semibold text-slate-950">Presupuesto: {{ $money($baseline['cost']['total'] ?? 0) }}</h2>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Partidas de presupuesto de la versión {{ $number }}</caption>
                    <thead class="bg-slate-100 text-slate-900"><tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Partida</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Categoría</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">Monto</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($baseline['cost']['items'] ?? [] as $item)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $item['name'] }}</th>
                                <td class="px-4 py-3 text-slate-800">{{ $categories[$item['category'] ?? ''] ?? '—' }}</td>
                                <td class="px-4 py-3 text-right text-slate-800">{{ $money($item['amount'] ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-3 text-slate-700">Sin partidas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
