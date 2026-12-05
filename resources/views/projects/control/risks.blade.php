@extends('layouts.app')

@section('title', 'Riesgos · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $levelClass = [
        'alto' => 'border-rose-400 bg-rose-50 text-rose-900',
        'medio' => 'border-amber-400 bg-amber-50 text-amber-950',
        'bajo' => 'border-emerald-400 bg-emerald-50 text-emerald-900',
    ];
    $statusLabels = collect($statuses)->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all();
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Seguimiento de riesgos</h1>
            <p class="mt-2 text-sm text-slate-700">Los riesgos del plan congelado y los que surjan durante el proyecto, con su estado y su historial.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @error('control')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror
        @error('status')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: los riesgos quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">Los riesgos están en solo lectura (solo el gerente asignado los modifica, con el proyecto activo y en Seguimiento y control).</p>
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Riesgos con seguimiento ({{ count($risks) }})</h2>

            @if ($risks === [])
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-sm text-slate-700">Aún no hay riesgos con seguimiento.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Riesgos del proyecto con su nivel y estado actual</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Riesgo</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Origen</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Nivel</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Responsable</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($risks as $risk)
                                @php($level = $levelOf($risk))
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $risk->description }}</th>
                                    <td class="px-4 py-3 text-slate-800">{{ $risk->source === 'plan' ? 'Plan' : 'Nuevo' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($level)
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $levelClass[$level->value] }}">{{ $level->label() }} ({{ $risk->probability * $risk->impact }})</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $risk->owner ?: '—' }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-950">{{ $risk->status->label() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="space-y-3">
                    @foreach ($risks as $risk)
                        <details class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                            <summary class="min-h-11 cursor-pointer text-sm font-semibold text-slate-950">{{ $risk->description }} · {{ $risk->status->label() }}</summary>

                            <div class="mt-3 space-y-3 text-sm text-slate-800">
                                @if ($risk->response)<p><strong>Respuesta:</strong> {{ $risk->response }}</p>@endif
                                @if ($risk->trigger)<p><strong>Disparador:</strong> {{ $risk->trigger }}</p>@endif
                                @if ($risk->incident_id && isset($incidents[$risk->incident_id]))<p><strong>Incidente vinculado:</strong> {{ $incidents[$risk->incident_id] }}</p>@endif
                                @if ($risk->change_request_id && isset($changes[$risk->change_request_id]))
                                    <p><strong>Solicitud vinculada:</strong> <a href="{{ route('projects.control.changes.show', [$project, $risk->change_request_id]) }}" class="text-blue-900 underline underline-offset-2">{{ $changes[$risk->change_request_id] }}</a></p>
                                @endif

                                <h3 class="font-semibold text-slate-950">Historial de estados</h3>
                                <ol class="list-decimal space-y-1 pl-5">
                                    @foreach ($risk->history as $entry)
                                        <li>{{ $statusLabels[$entry['status']] ?? $entry['status'] }} · {{ \Illuminate\Support\Carbon::parse($entry['at'])->format('Y-m-d H:i') }} (UTC) · {{ $entry['by_name'] }}@if (! empty($entry['note'])) — {{ $entry['note'] }}@endif</li>
                                    @endforeach
                                </ol>
                            </div>

                            @if ($canEdit)
                                <form method="POST" action="{{ route('projects.control.risks.status', [$project, $risk]) }}" class="mt-4 grid gap-4 border-t border-slate-200 pt-4 md:grid-cols-2" novalidate>
                                    @csrf @method('PATCH')
                                    <div>
                                        <label for="status-{{ $risk->id }}" class="block text-sm font-semibold text-slate-900">Nuevo estado <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                                        <select id="status-{{ $risk->id }}" name="status" class="{{ $control }}">
                                            @foreach ($statuses as $status)
                                                <option value="{{ $status->value }}" @selected($risk->status === $status)>{{ $status->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="trigger-{{ $risk->id }}" class="block text-sm font-semibold text-slate-900">Disparador</label>
                                        <input id="trigger-{{ $risk->id }}" name="trigger" type="text" value="{{ $risk->trigger }}" class="{{ $control }}">
                                    </div>
                                    <div>
                                        <label for="incident-{{ $risk->id }}" class="block text-sm font-semibold text-slate-900">Incidente vinculado</label>
                                        <select id="incident-{{ $risk->id }}" name="incident_id" class="{{ $control }}">
                                            <option value="">Sin vínculo</option>
                                            @foreach ($incidents as $incidentId => $title)
                                                <option value="{{ $incidentId }}" @selected($risk->incident_id === $incidentId)>{{ $title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="change-{{ $risk->id }}" class="block text-sm font-semibold text-slate-900">Solicitud de cambio vinculada</label>
                                        <select id="change-{{ $risk->id }}" name="change_request_id" class="{{ $control }}">
                                            <option value="">Sin vínculo</option>
                                            @foreach ($changes as $changeId => $title)
                                                <option value="{{ $changeId }}" @selected($risk->change_request_id === $changeId)>{{ $title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label for="note-{{ $risk->id }}" class="block text-sm font-semibold text-slate-900">Nota del cambio</label>
                                        <input id="note-{{ $risk->id }}" name="note" type="text" class="{{ $control }}">
                                    </div>
                                    <div class="flex flex-wrap gap-3 md:col-span-2">
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Guardar estado<span class="sr-only"> de «{{ $risk->description }}»</span></button>
                                    </div>
                                </form>

                                @if ($risk->source === 'nuevo')
                                    <form method="POST" action="{{ route('projects.control.risks.destroy', [$project, $risk]) }}" class="mt-3">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                data-confirm-dialog="confirm-risk-dialog"
                                                data-confirm-text="Se eliminará el riesgo «{{ $risk->description }}». La acción queda en la bitácora."
                                                data-confirm-action-label="Eliminar"
                                                class="inline-flex min-h-11 items-center rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-900 hover:bg-rose-50">Eliminar riesgo<span class="sr-only"> «{{ $risk->description }}»</span></button>
                                    </form>
                                @endif
                            @endif
                        </details>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($canEdit)
            <x-confirm-dialog id="confirm-risk-dialog" title="Eliminar riesgo" />

            <section aria-labelledby="nuevo-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="nuevo-titulo" class="text-lg font-semibold text-slate-950">Nuevo riesgo</h2>
                <form method="POST" action="{{ route('projects.control.risks.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-2" novalidate>
                    @csrf
                    <div class="md:col-span-2"><x-form-field name="description" label="Descripción del riesgo" type="textarea" :required="true" /></div>
                    <x-form-field name="probability" label="Probabilidad (1 a 5)" type="number" :required="true" :attrs="['min' => '1', 'max' => '5', 'step' => '1']" />
                    <x-form-field name="impact" label="Impacto (1 a 5)" type="number" :required="true" :attrs="['min' => '1', 'max' => '5', 'step' => '1']" />
                    <x-form-field name="response" label="Respuesta planificada" />
                    <x-form-field name="owner" label="Responsable" />
                    <div class="md:col-span-2"><x-form-field name="trigger" label="Disparador" hint="Señal que indica que el riesgo se está materializando." /></div>
                    <div class="flex items-end md:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Registrar riesgo</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
