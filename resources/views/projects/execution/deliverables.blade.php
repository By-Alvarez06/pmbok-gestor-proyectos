@extends('layouts.app')

@section('title', 'Entregables · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $decisionLabels = ['presentado' => 'Presentado al cliente', 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado', 'reabierto' => 'Reabierto'];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Entregables y aceptación del cliente</h1>
            <p class="mt-2 text-sm text-slate-700">Cada elemento de alcance de la línea base es un entregable. El gerente registra aquí la decisión del cliente; un entregable rechazado vuelve a trabajo.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.execution.partials.subnav', ['project' => $project])

        @error('execution')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: la aceptación queda en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                Los datos de ejecución están en solo lectura (solo el gerente asignado los edita, con el proyecto activo y en las fases de Ejecución o Seguimiento y control).
            </p>
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Entregables ({{ count($deliverables) }})</h2>

            @if ($deliverables === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">
                    No hay entregables: la línea base congelada no tiene elementos de alcance.
                </div>
            @endif

            <ul class="space-y-4">
                @foreach ($deliverables as $deliverable)
                    @php
                        $key = (string) $deliverable->getKey();
                        $last = $deliverable->lastDecision();
                        $rejected = $deliverable->status === \App\Enums\DeliverableAcceptanceStatus::EnTrabajo && ($last['type'] ?? null) === 'rechazado';
                        $active = old('deliverable_id') === $key;
                        $badge = match (true) {
                            $rejected => ['Rechazado: vuelve a trabajo', 'border-rose-300 bg-rose-50 text-rose-900'],
                            $deliverable->status === \App\Enums\DeliverableAcceptanceStatus::Aceptado => ['Aceptado', 'border-emerald-300 bg-emerald-50 text-emerald-900'],
                            $deliverable->status === \App\Enums\DeliverableAcceptanceStatus::Presentado => ['Presentado', 'border-blue-300 bg-blue-50 text-blue-900'],
                            default => ['En trabajo', 'border-slate-300 bg-slate-100 text-slate-800'],
                        };
                    @endphp
                    <li class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h3 class="text-base font-semibold text-slate-950">@if ($deliverable->code)<span class="font-mono text-sm">{{ $deliverable->code }}</span> · @endif{{ $deliverable->name }}</h3>
                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                        </div>

                        @if ($rejected)
                            <p class="mt-2 text-sm text-rose-900"><span class="font-semibold">Motivo del rechazo:</span> {{ $last['note'] }}</p>
                        @endif

                        <div class="mt-3">
                            <h4 class="text-sm font-semibold text-slate-900">Criterios de aceptación</h4>
                            @if ($deliverable->acceptance_criteria === [])
                                <p class="text-sm text-slate-700">La planificación no definió criterios para este entregable.</p>
                            @else
                                <ul class="mt-1 list-disc space-y-1 pl-5 text-sm text-slate-800">
                                    @foreach ($deliverable->acceptance_criteria as $criterion)
                                        <li>{{ $criterion['criterion'] ?? '—' }} — <span class="font-medium">Aceptación:</span> {{ $criterion['acceptance_criteria'] ?? '—' }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        @if ($deliverable->decisions !== [])
                            <div class="mt-3">
                                <h4 class="text-sm font-semibold text-slate-900">Historial</h4>
                                <ol class="mt-1 space-y-1 text-sm text-slate-800">
                                    @foreach ($deliverable->decisions as $decision)
                                        <li>
                                            <span class="font-medium">{{ $decisionLabels[$decision['type']] ?? $decision['type'] }}</span>
                                            · {{ \Carbon\CarbonImmutable::parse($decision['at'])->format('Y-m-d H:i') }} UTC
                                            · registrado por {{ $decision['by_name'] }}
                                            @if ($decision['decided_by_client']) · decidió: {{ $decision['decided_by_client'] }} @endif
                                            @if ($decision['note']) · «{{ $decision['note'] }}» @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif

                        @if ($canEdit)
                            <div class="mt-4 border-t border-slate-100 pt-4">
                                @if ($deliverable->status === \App\Enums\DeliverableAcceptanceStatus::EnTrabajo)
                                    <form method="POST" action="{{ route('projects.execution.deliverables.present', [$project, $deliverable]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                            Presentar al cliente<span class="sr-only">: {{ $deliverable->name }}</span>
                                        </button>
                                    </form>
                                @elseif ($deliverable->status === \App\Enums\DeliverableAcceptanceStatus::Presentado)
                                    <form method="POST" novalidate class="space-y-4" action="{{ route('projects.execution.deliverables.decide', [$project, $deliverable]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="deliverable_id" value="{{ $key }}">
                                        <fieldset>
                                            <legend class="text-sm font-semibold text-slate-900">Decisión del cliente <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></legend>
                                            <div class="mt-2 flex flex-wrap gap-4">
                                                @foreach (['aceptado' => 'Aceptado', 'rechazado' => 'Rechazado'] as $value => $label)
                                                    <label class="inline-flex min-h-10 items-center gap-2 text-sm text-slate-900">
                                                        <input type="radio" name="decision" value="{{ $value }}" class="size-5" @checked($active && old('decision') === $value)> {{ $label }}
                                                    </label>
                                                @endforeach
                                            </div>
                                            @if ($active) @error('decision')<p role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror @endif
                                        </fieldset>
                                        <div>
                                            <label for="decided_by-{{ $key }}" class="block text-sm font-semibold text-slate-900">Quién decide por el cliente <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                                            <input id="decided_by-{{ $key }}" name="decided_by" type="text" value="{{ $active ? old('decided_by') : '' }}" class="{{ $control }}"
                                                   @if ($active && $errors->has('decided_by')) aria-invalid="true" aria-describedby="decided_by-{{ $key }}-error" @endif>
                                            @if ($active) @error('decided_by')<p id="decided_by-{{ $key }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror @endif
                                        </div>
                                        <div>
                                            <label for="note-{{ $key }}" class="block text-sm font-semibold text-slate-900">Nota o motivo</label>
                                            <p id="note-{{ $key }}-hint" class="mt-1 text-sm text-slate-700">Obligatorio si el cliente rechaza el entregable.</p>
                                            <textarea id="note-{{ $key }}" name="note" rows="3" class="{{ $control }}"
                                                      aria-describedby="note-{{ $key }}-hint{{ $active && $errors->has('note') ? ' note-'.$key.'-error' : '' }}"
                                                      @if ($active && $errors->has('note')) aria-invalid="true" @endif>{{ $active ? old('note') : '' }}</textarea>
                                            @if ($active) @error('note')<p id="note-{{ $key }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror @endif
                                        </div>
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Registrar decisión<span class="sr-only"> sobre {{ $deliverable->name }}</span></button>
                                    </form>
                                @else
                                    <form method="POST" novalidate class="space-y-3" action="{{ route('projects.execution.deliverables.reopen', [$project, $deliverable]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="deliverable_id" value="{{ $key }}">
                                        <div>
                                            <label for="reopen-{{ $key }}" class="block text-sm font-semibold text-slate-900">Motivo de la reapertura <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                                            <textarea id="reopen-{{ $key }}" name="note" rows="2" class="{{ $control }}"
                                                      @if ($active && $errors->has('note')) aria-invalid="true" aria-describedby="reopen-{{ $key }}-error" @endif>{{ $active ? old('note') : '' }}</textarea>
                                            @if ($active) @error('note')<p id="reopen-{{ $key }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror @endif
                                        </div>
                                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Reabrir<span class="sr-only"> {{ $deliverable->name }}</span></button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($unmatchedCriteria !== [])
            <section aria-labelledby="sin-entregable-titulo" class="space-y-3">
                <h2 id="sin-entregable-titulo" class="text-lg font-semibold text-slate-950">Criterios sin entregable asociado</h2>
                <p class="text-sm text-slate-700">La planificación los definió para un nombre que no coincide con ningún elemento de alcance.</p>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="sr-only">Criterios de calidad sin entregable asociado</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Entregable indicado</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Criterio de calidad</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Criterio de aceptación</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($unmatchedCriteria as $criterion)
                                <tr>
                                    <td class="px-4 py-3 align-top">{{ $criterion['deliverable'] ?? '—' }}</td>
                                    <td class="px-4 py-3 align-top">{{ $criterion['criterion'] ?? '—' }}</td>
                                    <td class="px-4 py-3 align-top">{{ $criterion['acceptance_criteria'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
