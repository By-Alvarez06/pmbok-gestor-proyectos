@extends('layouts.app')

@section('title', 'Incidentes · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $actionLabels = ['creado' => 'Creado', 'resuelto' => 'Resuelto', 'reabierto' => 'Reabierto'];
    $priorityClass = [
        'critica' => 'border-rose-400 bg-rose-50 text-rose-900',
        'alta' => 'border-amber-400 bg-amber-50 text-amber-950',
        'media' => 'border-blue-300 bg-blue-50 text-blue-900',
        'baja' => 'border-slate-300 bg-slate-100 text-slate-800',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Incidentes</h1>
            <p class="mt-2 text-sm text-slate-700">Bloqueos operativos de la ejecución. Un incidente crítico abierto impide completar la aceptación de entregables.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.execution.partials.subnav', ['project' => $project])

        @error('execution')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: los incidentes quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                Los datos de ejecución están en solo lectura (solo el gerente asignado los edita, con el proyecto activo y en las fases de Ejecución o Seguimiento y control).
            </p>
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Incidentes registrados ({{ count($incidents) }})</h2>
            <p class="text-sm text-slate-800">Abiertos: <span class="font-semibold">{{ $openCount }}</span> · Críticos abiertos: <span class="font-semibold">{{ $criticalOpen }}</span></p>

            @if ($incidents === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">
                    Aún no hay incidentes. {{ $canEdit ? 'Usa el formulario de abajo si surge un bloqueo.' : '' }}
                </div>
            @endif

            <ul class="space-y-4">
                @foreach ($incidents as $incident)
                    @php
                        $key = (string) $incident->getKey();
                        $isOpen = $incident->status === \App\Enums\IncidentStatus::Abierto;
                        $active = old('incident_id') === $key;
                    @endphp
                    <li class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h3 class="text-base font-semibold text-slate-950">{{ $incident->title }}</h3>
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $priorityClass[$incident->priority->value] }}">Prioridad: {{ $incident->priority->label() }}</span>
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $isOpen ? 'border-slate-500 bg-white text-slate-900' : 'border-emerald-300 bg-emerald-50 text-emerald-900' }}">{{ $incident->status->label() }}</span>
                            </div>
                        </div>

                        <p class="mt-2 text-sm text-slate-800">{{ $incident->description }}</p>
                        <dl class="mt-2 space-y-0.5 text-sm text-slate-800">
                            <div class="flex gap-1"><dt class="font-medium">Responsable:</dt><dd>{{ $incident->owner }}</dd></div>
                            @if ($incident->task_id)
                                <div class="flex gap-1"><dt class="font-medium">Tarea:</dt><dd>{{ $taskNames[$incident->task_id] ?? '(tarea eliminada)' }}</dd></div>
                            @endif
                            @unless ($isOpen)
                                <div class="flex gap-1"><dt class="font-medium">Resolución:</dt><dd>{{ $incident->resolution }} ({{ $incident->resolved_by_name }}, {{ \Carbon\CarbonImmutable::parse($incident->resolved_at)->format('Y-m-d H:i') }} UTC)</dd></div>
                            @endunless
                        </dl>

                        <div class="mt-3">
                            <h4 class="text-sm font-semibold text-slate-900">Historial</h4>
                            <ol class="mt-1 space-y-1 text-sm text-slate-800">
                                @foreach ($incident->history as $entry)
                                    <li>
                                        <span class="font-medium">{{ $actionLabels[$entry['action']] ?? $entry['action'] }}</span>
                                        · {{ \Carbon\CarbonImmutable::parse($entry['at'])->format('Y-m-d H:i') }} UTC · {{ $entry['by_name'] }}
                                        @if ($entry['note']) · «{{ $entry['note'] }}» @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        @if ($canEdit)
                            <div class="mt-4 space-y-4 border-t border-slate-100 pt-4">
                                @if ($isOpen)
                                    <form method="POST" novalidate class="space-y-3" action="{{ route('projects.execution.incidents.resolve', [$project, $incident]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="incident_id" value="{{ $key }}">
                                        <div>
                                            <label for="resolution-{{ $key }}" class="block text-sm font-semibold text-slate-900">Resolución <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                                            <textarea id="resolution-{{ $key }}" name="resolution" rows="2" class="{{ $control }}"
                                                      @if ($active && $errors->has('resolution')) aria-invalid="true" aria-describedby="resolution-{{ $key }}-error" @endif>{{ $active ? old('resolution') : '' }}</textarea>
                                            @if ($active) @error('resolution')<p id="resolution-{{ $key }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror @endif
                                        </div>
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Resolver<span class="sr-only"> el incidente {{ $incident->title }}</span></button>
                                    </form>
                                @else
                                    <form method="POST" novalidate class="space-y-3" action="{{ route('projects.execution.incidents.reopen', [$project, $incident]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="incident_id" value="{{ $key }}">
                                        <div>
                                            <label for="reopen-{{ $key }}" class="block text-sm font-semibold text-slate-900">Motivo de la reapertura (opcional)</label>
                                            <input id="reopen-{{ $key }}" name="note" type="text" maxlength="300" value="{{ $active ? old('note') : '' }}" class="{{ $control }}">
                                        </div>
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Reabrir<span class="sr-only"> el incidente {{ $incident->title }}</span></button>
                                    </form>
                                @endif

                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('projects.execution.incidents.index', [$project, 'editar' => $key]) }}#formulario-incidente"
                                       class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">Editar<span class="sr-only"> el incidente {{ $incident->title }}</span></a>
                                    <form method="POST" action="{{ route('projects.execution.incidents.destroy', [$project, $incident]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                data-confirm-dialog="confirm-incident-dialog"
                                                data-confirm-text="Se eliminará el incidente «{{ $incident->title }}». La acción queda en la bitácora."
                                                data-confirm-action-label="Eliminar"
                                                class="inline-flex min-h-10 items-center rounded-lg border border-rose-300 px-3 py-1.5 text-sm font-semibold text-rose-800 hover:bg-rose-50">Eliminar<span class="sr-only"> el incidente {{ $incident->title }}</span></button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($canEdit)
            @php
                $currentPriority = old('priority', $editing?->priority->value);
                $currentTask = old('task_id', $editing?->task_id);
            @endphp
            <section id="formulario-incidente" aria-labelledby="formulario-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="formulario-titulo" class="text-lg font-semibold text-slate-950">{{ $editing ? 'Editar incidente' : 'Registrar incidente' }}</h2>

                <form method="POST" novalidate class="space-y-5"
                      action="{{ $editing ? route('projects.execution.incidents.update', [$project, $editing]) : route('projects.execution.incidents.store', $project) }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <x-form-field name="title" label="Título" :required="true" :value="$editing?->title" />
                    <x-form-field name="description" label="Descripción" type="textarea" :required="true" :value="$editing?->description" hint="Hasta 1000 caracteres." />

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="priority" class="block text-sm font-semibold text-slate-900">Prioridad <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                            <select id="priority" name="priority" class="{{ $control }}" @error('priority') aria-invalid="true" aria-describedby="priority-error" @enderror>
                                <option value="">Selecciona…</option>
                                @foreach ($priorities as $priority)
                                    <option value="{{ $priority->value }}" @selected((string) $currentPriority === $priority->value)>{{ $priority->label() }}</option>
                                @endforeach
                            </select>
                            @error('priority')<p id="priority-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                        </div>
                        <x-form-field name="owner" label="Responsable" :required="true" :value="$editing?->owner" />
                    </div>

                    <div>
                        <label for="task_id" class="block text-sm font-semibold text-slate-900">Tarea relacionada (opcional)</label>
                        <select id="task_id" name="task_id" class="{{ $control }}">
                            <option value="">Sin tarea</option>
                            @foreach ($tasks as $task)
                                <option value="{{ $task->getKey() }}" @selected((string) $currentTask === (string) $task->getKey())>{{ $task->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            {{ $editing ? 'Guardar cambios' : 'Registrar incidente' }}
                        </button>
                        @if ($editing)
                            <a href="{{ route('projects.execution.incidents.index', $project) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Cancelar edición</a>
                        @endif
                    </div>
                </form>
            </section>
        @endif
    </div>

    <x-confirm-dialog id="confirm-incident-dialog" title="Confirmar eliminación" />
@endsection
