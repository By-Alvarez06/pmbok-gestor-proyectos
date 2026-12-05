@extends('layouts.app')

@section('title', 'Cierre · '.$project->name.' | Gestor PMBOK')

@php
    $badge = static fn (bool $met): string => $met
        ? 'border-emerald-300 bg-emerald-50 text-emerald-900'
        : 'border-amber-300 bg-amber-50 text-amber-950';
    $rows = [
        ['Todos los entregables aceptados', $result['deliverables']['met'], $result['deliverables']['met']
            ? 'Cada elemento de alcance tiene su entregable aceptado.'
            : count($result['deliverables']['pending']).' sin aceptar.'],
        ['Sin solicitudes de cambio pendientes', $result['changes']['met'], $result['changes']['met']
            ? 'No hay solicitudes esperando decisión.'
            : count($result['changes']['pending']).' pendientes de decisión.'],
        ['Informe final generado', $result['report']['met'], $result['report']['met']
            ? 'El informe final está generado.'
            : 'Aún no se ha generado el informe final.'],
        ['Lecciones aprendidas consolidadas', $result['lessons']['met'], $result['lessons']['met']
            ? 'Consolidación confirmada con '.$result['lessons']['count'].' lecciones.'
            : ($result['lessons']['count'] === 0 ? 'No hay lecciones registradas.' : 'Falta confirmar la consolidación (o cambió una lección después de confirmarla).')],
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Cierre del proyecto</h1>
            <p class="mt-2 text-sm text-slate-700">Condiciones que deben cumplirse para solicitar el cierre y archivar el proyecto en solo lectura.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.closure.partials.subnav', ['project' => $project])

        @if ($project->isArchived())
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">El proyecto está archivado: el cierre está en solo lectura.</p>
        @elseif ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de cierre pendiente de la PMO: el cierre queda en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El cierre está en solo lectura (solo el gerente asignado lo modifica, con el proyecto activo y en la fase Cierre).
            </p>
        @endif

        <section aria-labelledby="condiciones-titulo" class="space-y-3">
            <h2 id="condiciones-titulo" class="text-lg font-semibold text-slate-950">Condiciones de cierre</h2>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Condiciones que bloquean el cierre del proyecto y su estado</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Condición</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($rows as [$label, $met, $detail])
                            <tr>
                                <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $label }}</th>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-xs font-semibold {{ $badge($met) }}">{{ $met ? 'Cumplida' : 'Pendiente' }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-800">{{ $detail }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($result['blocking_met'])
                <p role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
                    Todas las condiciones se cumplen: puedes solicitar el cierre desde el
                    <a href="{{ route('projects.show', $project) }}" class="font-semibold underline">resumen y fases</a>.
                </p>
            @else
                <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    Aún no se puede solicitar el cierre: resuelve las condiciones pendientes.
                </p>
            @endif
        </section>

        @if ($result['deliverables']['pending'] !== [])
            <section aria-labelledby="pend-entregables-titulo" class="space-y-3">
                <h2 id="pend-entregables-titulo" class="text-lg font-semibold text-slate-950">Entregables sin aceptar</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Elementos de alcance cuyo entregable aún no está aceptado</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Entregable</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($result['deliverables']['pending'] as $pending)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $pending['name'] }}</th>
                                    <td class="px-4 py-3 text-slate-800">{{ $pending['status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-sm text-slate-700"><a href="{{ route('projects.execution.deliverables.index', $project) }}" class="font-semibold underline">Ir a los entregables y su aceptación</a></p>
            </section>
        @endif

        @if ($result['changes']['pending'] !== [])
            <section aria-labelledby="pend-cambios-titulo" class="space-y-3">
                <h2 id="pend-cambios-titulo" class="text-lg font-semibold text-slate-950">Solicitudes de cambio pendientes</h2>
                <ul class="list-disc space-y-1 pl-6 text-sm text-slate-900">
                    @foreach ($result['changes']['pending'] as $change)
                        <li>{{ $change['title'] }}</li>
                    @endforeach
                </ul>
                <p class="text-sm text-slate-700"><a href="{{ route('projects.control.changes.index', $project) }}" class="font-semibold underline">Ver las solicitudes de cambio</a></p>
            </section>
        @endif

        <section aria-labelledby="riesgos-titulo" class="space-y-3">
            <h2 id="riesgos-titulo" class="text-lg font-semibold text-slate-950">Riesgos abiertos (aviso)</h2>
            @if ($result['risks']['warning'] === [])
                <p class="text-sm text-slate-800">No hay riesgos abiertos.</p>
            @else
                <p class="text-sm text-slate-800">No bloquean el cierre, pero conviene cerrarlos o documentarlos antes.</p>
                <ul class="list-disc space-y-1 pl-6 text-sm text-slate-900">
                    @foreach ($result['risks']['warning'] as $risk)
                        <li>{{ $risk['description'] }} — {{ $risk['status'] }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section aria-labelledby="entregables-fase-titulo" class="space-y-3">
            <h2 id="entregables-fase-titulo" class="text-lg font-semibold text-slate-950">Entregables de la fase</h2>
            <ul class="space-y-1 text-sm text-slate-900">
                @foreach ($deliverableStates as $code => $state)
                    <li><span class="font-semibold">{{ $code === 'cie-aceptacion-informe-final' ? 'Aceptación formal de entregables e informe final' : 'Consolidación de lecciones aprendidas' }}:</span>
                        {{ $state['done'] ? 'Completo' : 'Pendiente' }} — {{ $state['note'] }}</li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
