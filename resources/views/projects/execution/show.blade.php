@extends('layouts.app')

@section('title', 'Ejecución · '.$project->name.' | Gestor PMBOK')

@php
    $activityNames = collect($activities)->pluck('name', 'id');
    $scopeNames = collect($scopeItems)->pluck('name', 'id');
    $sourceLabel = static fn ($task): ?string => match ($task->source_type) {
        'activity' => 'Actividad: '.($activityNames[$task->source_id] ?? '(eliminada)'),
        'scope' => 'Alcance: '.($scopeNames[$task->source_id] ?? '(eliminado)'),
        default => null,
    };
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Ejecución del proyecto</h1>
            <p class="mt-2 text-sm text-slate-700">Gestiona las tareas derivadas de la planificación. Cada tarjeta se mueve de columna con los botones «Mover a».</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])

        @error('execution')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])

        @include('projects.execution.partials.subnav', ['project' => $project])

        <section aria-labelledby="resumen-titulo" class="space-y-3">
            <h2 id="resumen-titulo" class="text-lg font-semibold text-slate-950">Resumen</h2>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs"><dt class="text-sm text-slate-700">Avance ponderado</dt><dd class="text-2xl font-bold text-slate-950">{{ number_format($progress, 1) }} %</dd></div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs"><dt class="text-sm text-slate-700">Horas registradas</dt><dd class="text-2xl font-bold text-slate-950">{{ number_format($totals['hours'], 2) }}</dd></div>
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs"><dt class="text-sm text-slate-700">Costo real</dt><dd class="text-2xl font-bold text-slate-950">$ {{ number_format($totals['cost'], 2) }}</dd></div>
            </dl>
        </section>

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: la ejecución queda en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                Los datos de ejecución están en solo lectura (solo el gerente asignado los edita, con el proyecto activo y en las fases de Ejecución o Seguimiento y control).
            </p>
        @endif

        @unless ($hasBaseline)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Este proyecto no tiene líneas base congeladas: las tareas se registran sin vínculo a la planificación.</p>
        @endunless

        <section aria-labelledby="tablero-titulo" class="space-y-3">
            <h2 id="tablero-titulo" class="text-lg font-semibold text-slate-950">Tablero de tareas ({{ $total }})</h2>

            @if ($total === 0)
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">
                    Aún no hay tareas en este proyecto. {{ $canEdit ? 'Usa el formulario de abajo para añadir la primera.' : '' }}
                </div>
            @endif

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                @foreach ($statuses as $status)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <h3 class="text-base font-semibold text-slate-950">{{ $status->label() }} <span class="font-normal text-slate-700">({{ count($board[$status->value]) }})</span></h3>
                        @if ($board[$status->value] === [])
                            <p class="mt-2 text-sm text-slate-700">Sin tareas en esta columna.</p>
                        @else
                            <ul class="mt-3 space-y-3">
                                @foreach ($board[$status->value] as $task)
                                    @include('projects.execution.partials.task-card', ['task' => $task, 'status' => $status])
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        @if ($canEdit)
            @include('projects.execution.partials.task-form')
        @endif
    </div>

    <x-confirm-dialog id="confirm-execution-dialog" title="Confirmar eliminación" />
@endsection
