@extends('layouts.app')

@section('title', 'Acta de constitución · '.$project->name.' | Gestor PMBOK')

@php
    use App\Enums\CharterStatus;

    $status = $charter?->status;
    $readOnly = ! $canEdit;
    $value = static fn (string $field): mixed => $values instanceof \App\Models\ProjectCharter
        ? ($values->getAttribute($field) instanceof \Carbon\CarbonInterface ? $values->getAttribute($field)->format('Y-m-d') : $values->getAttribute($field))
        : ($values[$field] ?? null);

    $sections = [
        'Propósito del proyecto' => [
            ['objective', 'Objetivo del proyecto', 'textarea', true, '¿Qué resultado concreto debe lograr el proyecto?'],
            ['success_criteria', 'Criterios de éxito', 'textarea', true, 'Cómo se medirá que el proyecto tuvo éxito (indicadores y metas).'],
            ['business_case', 'Justificación de negocio', 'textarea', true, 'Por qué la organización invierte en este proyecto.'],
        ],
        'Alcance, hitos y riesgos' => [
            ['high_level_scope', 'Alcance de alto nivel', 'textarea', true, 'Qué incluye y qué no incluye el proyecto, a grandes rasgos.'],
            ['milestones', 'Hitos principales', 'textarea', false, 'Opcional. Un hito por línea con su fecha estimada.'],
            ['high_level_risks', 'Riesgos de alto nivel', 'textarea', false, 'Opcional. Riesgos conocidos al inicio; se detallan en Planificación.'],
        ],
        'Supuestos y restricciones' => [
            ['assumptions', 'Supuestos', 'textarea', false, 'Opcional. Condiciones que se dan por ciertas.'],
            ['constraints', 'Restricciones', 'textarea', false, 'Opcional. Límites de tiempo, costo, normativa o tecnología.'],
        ],
    ];

    $statusStyles = [
        'borrador' => 'border-amber-300 bg-amber-50 text-amber-950',
        'lista_para_aprobacion' => 'border-sky-300 bg-sky-50 text-sky-950',
        'aprobada' => 'border-emerald-300 bg-emerald-50 text-emerald-950',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Acta de constitución</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                Estado:
                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $status ? $statusStyles[$status->value] : 'border-slate-300 bg-slate-100 text-slate-900' }}">
                    {{ $status?->label() ?? 'Sin redactar' }}
                </span>
                @if ($charter?->approved_at)
                    <span>Aprobada el {{ $charter->approved_at->format('Y-m-d') }}.</span>
                @endif
            </p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])

        @error('initiation')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])

        @if ($hasPendingTransition)
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                Hay una solicitud de paso de fase pendiente de la PMO: el acta queda bloqueada hasta que se resuelva.
            </div>
        @elseif ($project->isArchived())
            <div role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El proyecto está archivado: el acta se muestra en solo lectura.
            </div>
        @elseif ($project->current_phase !== \App\Enums\ProjectPhase::Inicio)
            <div role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El proyecto ya salió de la fase de Inicio: el acta se conserva en solo lectura. Los cambios posteriores se tramitan como solicitudes de cambio.
            </div>
        @endif

        @php($lastDecision = $charter?->latestDecision())
        @if ($lastDecision && $lastDecision['type'] === \App\Enums\CharterDecisionType::Devuelta->value && $status === CharterStatus::Borrador)
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <p class="font-semibold">El sponsor devolvió el acta el {{ $lastDecision['decided_on'] }}.</p>
                <p class="mt-1">Motivo: {{ $lastDecision['comment'] }}</p>
            </div>
        @endif

        @if (! $charter && $readOnly)
            <section aria-labelledby="sin-acta" class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center">
                <h2 id="sin-acta" class="text-base font-semibold text-slate-950">Aún no hay acta de constitución</h2>
                <p class="mt-2 text-sm text-slate-700">El gerente asignado redacta el acta durante la fase de Inicio. Cuando esté completa, la PMO podrá registrar la aprobación del sponsor.</p>
            </section>
        @else
            @if ($canEdit && $missingFields !== [])
                <div role="status" aria-labelledby="faltantes-titulo" class="rounded-lg border border-sky-300 bg-sky-50 px-4 py-3 text-sm text-sky-950">
                    <p id="faltantes-titulo" class="font-semibold">Para dejar el acta lista para aprobación faltan {{ count($missingFields) }} campos obligatorios:</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($missingFields as $label)
                            <li>{{ $label }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1">Puedes guardar como borrador en cualquier momento.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('projects.charter.update', $project) }}" class="space-y-6" novalidate>
                @csrf
                @method('PUT')
                @if ($charter)
                    <input type="hidden" name="version" value="{{ old('version', $charter->version) }}">
                @endif
                @if ($status === CharterStatus::Aprobada)
                    <input type="hidden" name="confirm_void_approval" value="1">
                @endif

                @foreach ($sections as $sectionTitle => $fields)
                    <fieldset class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                        <legend class="px-1 text-base font-semibold text-slate-950">{{ $sectionTitle }}</legend>
                        @foreach ($fields as [$field, $label, $type, $required, $hint])
                            <x-form-field :name="$field" :label="$label" :type="$type" :required="$required" :hint="$hint" :value="$value($field)" :readonly="$readOnly" />
                        @endforeach
                    </fieldset>
                @endforeach

                <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:grid-cols-3">
                    <legend class="px-1 text-base font-semibold text-slate-950">Presupuesto y fechas preliminares</legend>
                    <x-form-field name="preliminary_budget" label="Presupuesto preliminar (USD)" type="number" :required="true" :value="$value('preliminary_budget')" :readonly="$readOnly" :attrs="['step' => '0.01', 'min' => '0', 'inputmode' => 'decimal']" />
                    <x-form-field name="preliminary_start_date" label="Fecha de inicio preliminar" type="date" :required="true" :value="$value('preliminary_start_date')" :readonly="$readOnly" />
                    <x-form-field name="preliminary_end_date" label="Fecha de fin preliminar" type="date" :required="true" :value="$value('preliminary_end_date')" :readonly="$readOnly" />
                </fieldset>

                <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:grid-cols-2">
                    <legend class="px-1 text-base font-semibold text-slate-950">Sponsor</legend>
                    <x-form-field name="sponsor_name" label="Nombre del sponsor" :required="true" :value="$value('sponsor_name')" :readonly="$readOnly" autocomplete="off" />
                    <x-form-field name="sponsor_title" label="Cargo del sponsor" :required="true" :value="$value('sponsor_title')" :readonly="$readOnly" autocomplete="off" />
                </fieldset>

                @if ($canEdit)
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit"
                                @if ($status === CharterStatus::Aprobada)
                                    data-confirm-dialog="confirm-charter-dialog"
                                    data-confirm-text="El acta ya fue aprobada por el sponsor. Si guardas cambios, la aprobación queda anulada, el acta vuelve a borrador y la PMO deberá registrar una nueva aprobación."
                                    data-confirm-action-label="Anular aprobación y guardar"
                                @endif
                                class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Guardar acta
                        </button>
                        <p class="text-sm text-slate-700">Los campos marcados con <span aria-hidden="true" class="text-rose-700">*</span> son obligatorios para enviarla a aprobación.</p>
                    </div>
                @endif
            </form>
        @endif


        @if ($canDecide)
            <section aria-labelledby="decision-titulo" class="space-y-4 rounded-xl border border-sky-200 bg-white p-6 shadow-xs">
                <div>
                    <h2 id="decision-titulo" class="text-lg font-semibold text-slate-950">Registrar la decisión del sponsor</h2>
                    <p class="mt-1 text-sm text-slate-700">Registra, en nombre del sponsor, si aprueba el acta o la devuelve al gerente con observaciones.</p>
                </div>
                <form method="POST" action="{{ route('projects.charter.decide', $project) }}" class="space-y-5" novalidate>
                    @csrf
                    <input type="hidden" name="version" value="{{ $charter->version }}">
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-900">Decisión <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></legend>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach (['aprobar' => 'Aprobar el acta', 'devolver' => 'Devolver con observaciones'] as $option => $optionLabel)
                                <label class="inline-flex min-h-11 items-center gap-2 text-sm text-slate-900">
                                    <input type="radio" name="decision" value="{{ $option }}" @checked(old('decision') === $option) class="size-5 border-slate-500"
                                           @error('decision') aria-invalid="true" aria-describedby="decision-error" @enderror>
                                    {{ $optionLabel }}
                                </label>
                            @endforeach
                        </div>
                        @error('decision')
                            <p id="decision-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </fieldset>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-form-field name="sponsor_name" id="decision_sponsor_name" label="Nombre del sponsor" :required="true" :value="$charter->sponsor_name" autocomplete="off" />
                        <x-form-field name="decided_on" id="decision_decided_on" label="Fecha de la decisión" type="date" :required="true" :value="now()->format('Y-m-d')" :attrs="['max' => now()->format('Y-m-d')]" />
                    </div>
                    <x-form-field name="comment" id="decision_comment" label="Comentario o motivo de la devolución" type="textarea" :required="true"
                                  hint="Entre 5 y 1000 caracteres. Si devuelves el acta, explica qué debe corregir el gerente." />
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Registrar decisión
                    </button>
                </form>
            </section>
        @endif

        @if ($charter && $charter->decisionList() !== [])
            <section aria-labelledby="historial-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="historial-titulo" class="text-lg font-semibold text-slate-950">Historial de decisiones</h2>
                <ol class="space-y-3">
                    @foreach (array_reverse($charter->decisionList()) as $decision)
                        @php($decisionType = \App\Enums\CharterDecisionType::tryFrom((string) ($decision['type'] ?? '')))
                        <li class="rounded-lg border border-slate-200 p-4 text-sm">
                            <p class="font-semibold text-slate-950">{{ $decisionType?->label() ?? 'Decisión' }}</p>
                            <p class="text-slate-700">
                                @if ($decision['sponsor_name'] ?? null)
                                    Sponsor: {{ $decision['sponsor_name'] }} · Fecha: {{ $decision['decided_on'] }} ·
                                @endif
                                Registrada por {{ $decision['recorded_by_name'] ?? 'Sistema' }} sobre la versión {{ $decision['charter_version'] ?? '—' }}
                            </p>
                            <p class="mt-1 text-slate-900">{{ $decision['comment'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>

    <x-confirm-dialog id="confirm-charter-dialog" title="Confirmar cambio en el acta" />
@endsection
