@extends('layouts.app')

@section('title', 'Horas y costos · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $money = static fn (float $value): string => '$ '.number_format($value, 2);
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Horas y costos reales</h1>
            <p class="mt-2 text-sm text-slate-700">El costo real acumulado de estos registros alimenta el valor ganado del seguimiento y control.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.execution.partials.subnav', ['project' => $project])

        @error('execution')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: los registros quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                Los datos de ejecución están en solo lectura (solo el gerente asignado los edita, con el proyecto activo y en las fases de Ejecución o Seguimiento y control).
            </p>
        @endif

        <section aria-labelledby="registros-titulo" class="space-y-3">
            <h2 id="registros-titulo" class="text-lg font-semibold text-slate-950">Registros de trabajo ({{ count($entries) }})</h2>

            @if ($entries === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">
                    Aún no hay registros de trabajo. {{ $canEdit ? ($tasks->isEmpty() ? 'Primero crea una tarea en el tablero.' : 'Usa el formulario de abajo para registrar el primero.') : '' }}
                </div>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="sr-only">Registros de horas y costo real por tarea</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Fecha</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Tarea</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Persona</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Horas</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Costo</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Nota</th>
                                @if ($canEdit)<th scope="col" class="px-4 py-3 font-semibold">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($entries as $entry)
                                <tr>
                                    <td class="px-4 py-3 align-top">{{ $entry->date }}</td>
                                    <td class="px-4 py-3 align-top">{{ $taskNames[$entry->task_id] ?? '(tarea eliminada)' }}</td>
                                    <td class="px-4 py-3 align-top">{{ $entry->member_name }}</td>
                                    <td class="px-4 py-3 text-right align-top">{{ number_format($entry->hours, 2) }}</td>
                                    <td class="px-4 py-3 text-right align-top">{{ number_format($entry->cost, 2) }}</td>
                                    <td class="px-4 py-3 align-top">{{ $entry->note ?? '—' }}</td>
                                    @if ($canEdit)
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex flex-wrap gap-2">
                                                <a href="{{ route('projects.execution.entries.index', [$project, 'editar' => $entry->getKey()]) }}#formulario-registro"
                                                   class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-900 hover:bg-slate-100">Editar<span class="sr-only"> el registro del {{ $entry->date }}</span></a>
                                                <form method="POST" action="{{ route('projects.execution.entries.destroy', [$project, $entry]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            data-confirm-dialog="confirm-entry-dialog"
                                                            data-confirm-text="Se eliminará este registro de trabajo y se recalcularán los totales. La acción queda en la bitácora."
                                                            data-confirm-action-label="Eliminar"
                                                            class="inline-flex min-h-10 items-center rounded-lg border border-rose-300 px-3 py-1.5 font-semibold text-rose-800 hover:bg-rose-50">Eliminar<span class="sr-only"> el registro del {{ $entry->date }}</span></button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-semibold text-slate-950">
                            <tr>
                                <th scope="row" colspan="3" class="px-4 py-3">Total del proyecto</th>
                                <td class="px-4 py-3 text-right">{{ number_format($totals['hours'], 2) }}</td>
                                <td class="px-4 py-3 text-right">{{ number_format($totals['cost'], 2) }}</td>
                                <td class="px-4 py-3" colspan="{{ $canEdit ? 2 : 1 }}"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>

        @if ($totalsByTask !== [])
            <section aria-labelledby="por-tarea-titulo" class="space-y-3">
                <h2 id="por-tarea-titulo" class="text-lg font-semibold text-slate-950">Totales por tarea</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="sr-only">Horas y costo real acumulados por tarea</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Tarea</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Horas</th>
                                <th scope="col" class="px-4 py-3 text-right font-semibold">Costo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($totalsByTask as $taskId => $total)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-medium">{{ $taskNames[$taskId] ?? '(tarea eliminada)' }}</th>
                                    <td class="px-4 py-3 text-right">{{ number_format($total['hours'], 2) }}</td>
                                    <td class="px-4 py-3 text-right">{{ $money($total['cost']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($canEdit && ! $tasks->isEmpty())
            @php
                $currentTask = old('task_id', $editing?->task_id);
                $currentMember = old('member_id', null);
            @endphp
            <section id="formulario-registro" aria-labelledby="formulario-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="formulario-titulo" class="text-lg font-semibold text-slate-950">{{ $editing ? 'Editar registro de trabajo' : 'Registrar trabajo' }}</h2>
                @if ($editing)<p class="text-sm text-slate-700">La tarea de un registro no se puede cambiar; elimina el registro y créalo de nuevo si te equivocaste de tarea.</p>@endif

                <form method="POST" novalidate class="space-y-5"
                      action="{{ $editing ? route('projects.execution.entries.update', [$project, $editing]) : route('projects.execution.entries.store', $project) }}">
                    @csrf
                    @if ($editing) @method('PUT') @endif

                    <div>
                        <label for="task_id" class="block text-sm font-semibold text-slate-900">
                            Tarea <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>
                        </label>
                        <select id="task_id" name="task_id" class="{{ $control }}" @disabled($editing !== null)
                                @error('task_id') aria-invalid="true" aria-describedby="task_id-error" @enderror>
                            <option value="">Selecciona…</option>
                            @foreach ($tasks as $task)
                                <option value="{{ $task->getKey() }}" @selected((string) $currentTask === (string) $task->getKey())>{{ $task->name }}</option>
                            @endforeach
                        </select>
                        @error('task_id')<p id="task_id-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-form-field name="date" label="Fecha" type="date" :required="true" :value="$editing?->date" :attrs="['max' => now('UTC')->format('Y-m-d')]" />
                        <x-form-field name="hours" label="Horas" type="number" :required="true" :value="$editing?->hours" :attrs="['step' => '0.25', 'min' => '0.25', 'inputmode' => 'decimal']" />
                        <x-form-field name="cost" label="Costo real (USD)" type="number" :required="true" :value="$editing?->cost" :attrs="['step' => '0.01', 'min' => '0', 'inputmode' => 'decimal']" />
                    </div>

                    @if ($team !== [])
                        <div>
                            <label for="member_id" class="block text-sm font-semibold text-slate-900">
                                Persona <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>
                            </label>
                            <select id="member_id" name="member_id" class="{{ $control }}"
                                    @error('member_id') aria-invalid="true" aria-describedby="member_id-error" @enderror>
                                <option value="">Selecciona…</option>
                                @foreach ($team as $member)
                                    <option value="{{ $member['id'] }}" @selected((string) $currentMember === (string) $member['id'] || ($editing && $editing->member_name === $member['name'] && $currentMember === null))>{{ $member['name'] }} ({{ $member['role'] }})</option>
                                @endforeach
                            </select>
                            @error('member_id')<p id="member_id-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    @else
                        <x-form-field name="member_name" label="Persona" :required="true" :value="$editing?->member_name" hint="No hay equipo congelado en la planificación: escribe el nombre." />
                    @endif

                    <x-form-field name="note" label="Nota (opcional)" type="textarea" :value="$editing?->note" hint="Hasta 300 caracteres." />

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            {{ $editing ? 'Guardar cambios' : 'Registrar trabajo' }}
                        </button>
                        @if ($editing)
                            <a href="{{ route('projects.execution.entries.index', $project) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Cancelar edición</a>
                        @endif
                    </div>
                </form>
            </section>
        @endif
    </div>

    <x-confirm-dialog id="confirm-entry-dialog" title="Confirmar eliminación" />
@endsection
