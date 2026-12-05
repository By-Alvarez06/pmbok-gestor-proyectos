@extends('layouts.app')

@section('title', $project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">
                    {{ $project->code }}
                </p>
                <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">
                    {{ $project->name }}
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($project->isArchived())
                    <span class="inline-flex rounded-full border border-slate-400 bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-900">
                        Archivado · Solo lectura
                    </span>
                @elseif (! $canManage)
                    <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                        Solo lectura
                    </span>
                @endif

                @if ($canUpdateMaster)
                    <a href="{{ route('admin.projects.edit', $project) }}"
                       class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                        Editar proyecto PMO
                    </a>
                @endif
            </div>
        </div>

        @error('transition')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                {{ $message }}
            </div>
        @enderror

        @if ($readiness->latestRejectedTransition && $project->isActive())
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                <p class="font-semibold">
                    Última solicitud rechazada ({{ $readiness->latestRejectedTransition->from_phase->label() }})
                </p>
                <p class="mt-1">
                    {{ $readiness->latestRejectedTransition->decision_comment }} —
                    <span class="text-xs">
                        {{ $readiness->latestRejectedTransition->reviewed_by_name }}
                        ({{ $readiness->latestRejectedTransition->decided_at?->format('Y-m-d H:i') }} UTC)
                    </span>
                </p>
            </div>
        @endif

        @include('projects.partials.initiation-nav', ['project' => $project])

        @include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])

        <section aria-label="Información del proyecto" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 text-sm">
                <div>
                    <dt class="font-semibold text-slate-700">Gerente asignado</dt>
                    <dd class="mt-1 text-slate-950">{{ $project->manager->name ?? 'Sin asignar' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-700">Estado</dt>
                    <dd class="mt-1 text-slate-950">{{ $project->status->label() }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-700">Inicio preliminar</dt>
                    <dd class="mt-1 text-slate-950">{{ $project->planned_start_date?->format('Y-m-d') ?? 'No definida' }}</dd>
                </div>
                @if ($project->planned_end_date)
                    <div>
                        <dt class="font-semibold text-slate-700">Fin planificado</dt>
                        <dd class="mt-1 text-slate-950">{{ $project->planned_end_date->format('Y-m-d') }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="font-semibold text-slate-700">Presupuesto preliminar</dt>
                    <dd class="mt-1 text-slate-950">
                        {{ $project->planned_budget !== null ? '$ '.number_format($project->planned_budget, 2) : 'No definido' }}
                    </dd>
                </div>
            </dl>

            <div class="border-t border-slate-200 pt-4">
                <h2 class="text-base font-semibold text-slate-950">Resumen operativo</h2>
                @if ($canManage)
                    <form method="POST" action="{{ route('projects.update', $project) }}" class="mt-3 space-y-4" novalidate>
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="summary" class="block text-sm font-semibold text-slate-900">
                                Descripción ejecutiva del proyecto
                            </label>
                            <textarea
                                id="summary"
                                name="summary"
                                rows="3"
                                @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror
                                class="mt-1.5 block w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                            >{{ old('summary', $project->summary) }}</textarea>
                            @error('summary')
                                <p id="summary-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit"
                                    class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Guardar resumen
                            </button>
                            <a href="{{ route('projects.index') }}"
                               class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                                Volver al listado
                            </a>
                        </div>
                    </form>
                @else
                    <p class="mt-2 text-sm leading-6 text-slate-800">
                        {{ $project->summary ?: 'Sin resumen operativo registrado.' }}
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('projects.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Volver al listado
                        </a>
                    </div>
                @endif
            </div>
        </section>

        @if ($project->isActive())
            <section aria-label="Entregables de la fase actual" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-950">
                        Entregables de la fase {{ $project->current_phase->label() }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-700">
                        Verifica cada entregable y su alineación con los dominios de desempeño PMBOK 7.
                    </p>
                </div>

                @if ($readiness->deliverables === [])
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-700">
                        No hay entregables activos configurados en el catálogo para esta fase.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($readiness->deliverables as $item)
                            @php($template = $item['template'])
                            <div class="rounded-lg border border-slate-200 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-1">
                                        <p class="font-semibold text-slate-950">
                                            {{ $template->name }}
                                            @if ($template->is_required)
                                                <span class="ml-2 inline-flex rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-950">Obligatorio</span>
                                            @else
                                                <span class="ml-2 inline-flex rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-800">Opcional</span>
                                            @endif
                                        </p>
                                        @if ($template->description)
                                            <p class="text-sm text-slate-700">{{ $template->description }}</p>
                                        @endif
                                        <div class="flex flex-wrap gap-1.5 pt-1">
                                            @foreach ($template->performanceDomainEnums() as $domain)
                                                <span class="inline-flex rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-950">
                                                    {{ $domain->label() }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold {{ $item['completed'] ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-slate-300 bg-slate-100 text-slate-800' }}">
                                        {{ $item['completed'] ? 'Completado' : 'Pendiente' }}
                                    </span>
                                </div>

                                @if ($item['evidence_note'])
                                    <p class="mt-2 text-xs text-slate-700">
                                        <span class="font-semibold">Evidencia:</span> {{ $item['evidence_note'] }}
                                    </p>
                                @endif

                                @if (\App\Services\PhaseEngineService::isManaged($template))
                                    @php($managedRoute = match (true) { str_starts_with($template->code, 'pla-') => 'projects.plan.show', str_starts_with($template->code, 'eje-') => 'projects.execution.show', str_starts_with($template->code, 'seg-') => 'projects.control.show', $template->code === 'ini-registro-interesados' => 'projects.stakeholders.index', default => 'projects.charter.show' })
                                    <p class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-700">
                                        Se actualiza automáticamente.
                                        <a href="{{ route($managedRoute, $project) }}" class="font-semibold text-blue-900 underline underline-offset-2">
                                            {{ match ($managedRoute) { 'projects.plan.show' => 'Ir al plan del proyecto', 'projects.execution.show' => 'Ir a la ejecución', 'projects.control.show' => 'Ir al seguimiento y control', 'projects.stakeholders.index' => 'Ir a interesados', default => 'Ir al acta de constitución' } }}
                                        </a>
                                    </p>
                                @elseif ($canManage && $readiness->pendingTransition === null)
                                    <form method="POST" action="{{ route('projects.deliverables.toggle', [$project, $template]) }}" class="mt-3 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-3">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="completed" value="{{ $item['completed'] ? '0' : '1' }}">

                                        <div class="min-w-60 flex-1">
                                            <label for="evidence_{{ $item['template_id'] }}" class="block text-xs font-semibold text-slate-800">
                                                Nota o referencia de evidencia
                                            </label>
                                            <input
                                                id="evidence_{{ $item['template_id'] }}"
                                                name="evidence_note"
                                                type="text"
                                                value="{{ $item['evidence_note'] ?? '' }}"
                                                placeholder="Ej. Acta aprobada v1.0 / Acta de comité"
                                                class="mt-1 block min-h-10 w-full rounded-lg border border-slate-400 bg-white px-3 py-1.5 text-sm text-slate-950"
                                            >
                                        </div>
                                        <button type="submit"
                                                class="inline-flex min-h-10 items-center rounded-lg border px-3.5 py-2 text-xs font-semibold {{ $item['completed'] ? 'border-slate-300 bg-white text-slate-900 hover:bg-slate-100' : 'border-slate-900 bg-slate-900 text-white hover:bg-slate-800' }}">
                                            {{ $item['completed'] ? 'Marcar como pendiente' : 'Marcar como completado' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($project->isActive() && ($canManage || $canReviewTransition || $canRollbackPhase))
            <section aria-label="Gestión de transición de fase" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-5">
                <h2 class="text-lg font-semibold text-slate-950">Control de paso de fase</h2>

                @if ($readiness->pendingTransition !== null)
                    <div class="rounded-lg border border-blue-300 bg-blue-50 p-4 text-sm text-blue-950 space-y-2">
                        <p class="font-semibold">
                            Solicitud de {{ $readiness->pendingTransition->transition_type->label() }} pendiente de revisión
                        </p>
                        <p>
                            Solicitada por <span class="font-semibold">{{ $readiness->pendingTransition->requested_by_name }}</span>
                            el {{ $readiness->pendingTransition->requested_at->format('Y-m-d H:i') }} UTC.
                        </p>
                        <p><span class="font-semibold">Comentario del gerente:</span> {{ $readiness->pendingTransition->request_comment }}</p>
                    </div>

                    @if ($canReviewTransition)
                        <div class="grid gap-4 md:grid-cols-2">
                            <form method="POST" action="{{ route('projects.transitions.approve', [$project, $readiness->pendingTransition]) }}" class="space-y-3 rounded-lg border border-emerald-200 bg-emerald-50/40 p-4" novalidate>
                                @csrf
                                <label for="approve_comment" class="block text-sm font-semibold text-slate-900">
                                    Comentario de aprobación formal <span aria-hidden="true" class="text-rose-700">*</span>
                                </label>
                                <textarea
                                    id="approve_comment"
                                    name="comment"
                                    rows="2"
                                    required
                                    class="block w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm text-slate-950"
                                >{{ old('comment') }}</textarea>
                                @error('comment')
                                    <p role="alert" class="text-xs font-medium text-rose-700">{{ $message }}</p>
                                @enderror
                                <button type="submit"
                                        class="inline-flex min-h-11 items-center rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900">
                                    {{ $project->current_phase->next() ? 'Aprobar paso a '.$project->current_phase->next()->label() : 'Aprobar cierre y archivar proyecto' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('projects.transitions.reject', [$project, $readiness->pendingTransition]) }}" class="space-y-3 rounded-lg border border-rose-200 bg-rose-50/40 p-4" novalidate>
                                @csrf
                                <label for="reject_comment" class="block text-sm font-semibold text-slate-900">
                                    Motivo de rechazo <span aria-hidden="true" class="text-rose-700">*</span>
                                </label>
                                <textarea
                                    id="reject_comment"
                                    name="comment"
                                    rows="2"
                                    required
                                    class="block w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm text-slate-950"
                                ></textarea>
                                <button
                                    type="submit"
                                    data-confirm-dialog="confirm-phase-action-dialog"
                                    data-confirm-text="¿Deseas rechazar esta solicitud de paso de fase? El proyecto permanecerá en la fase actual."
                                    data-confirm-action-label="Sí, rechazar solicitud"
                                    class="inline-flex min-h-11 items-center rounded-lg border border-rose-300 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-900 hover:bg-rose-100"
                                >
                                    Rechazar solicitud
                                </button>
                            </form>
                        </div>
                    @endif
                @elseif ($canManage)
                    <form method="POST" action="{{ route('projects.transitions.request', $project) }}" class="space-y-4" novalidate>
                        @csrf
                        <div>
                            <label for="transition_comment" class="block text-sm font-semibold text-slate-900">
                                Comentario de cierre de fase <span aria-hidden="true" class="text-rose-700">*</span>
                            </label>
                            <textarea
                                id="transition_comment"
                                name="comment"
                                rows="2"
                                required
                                @error('comment') aria-invalid="true" aria-describedby="transition_comment_error" @enderror
                                class="mt-1.5 block w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-950"
                            >{{ old('comment') }}</textarea>
                            @error('comment')
                                <p id="transition_comment_error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <button
                            type="submit"
                            @if (! $readiness->canRequestAdvance) disabled @endif
                            class="inline-flex min-h-11 items-center rounded-lg px-4 py-2 text-sm font-semibold text-white {{ $readiness->canRequestAdvance ? 'bg-slate-900 hover:bg-slate-800' : 'cursor-not-allowed bg-slate-400' }}"
                        >
                            {{ $project->current_phase->next() ? 'Solicitar paso a '.$project->current_phase->next()->label() : 'Solicitar aprobación de cierre' }}
                        </button>
                    </form>
                @endif

                @if ($canRollbackPhase && $readiness->pendingTransition === null)
                    <form method="POST" action="{{ route('projects.transitions.rollback', $project) }}" class="space-y-3 border-t border-slate-200 pt-4" novalidate>
                        @csrf
                        <label for="rollback_comment" class="block text-sm font-semibold text-slate-900">
                            Retroceso excepcional a {{ $project->current_phase->previous()?->label() }} (justificación obligatoria, mín. 10 caracteres)
                        </label>
                        <textarea
                            id="rollback_comment"
                            name="comment"
                            rows="2"
                            required
                            class="block w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm text-slate-950"
                        ></textarea>
                        <button
                            type="submit"
                            data-confirm-dialog="confirm-phase-action-dialog"
                            data-confirm-text="¿Confirmas el retroceso excepcional hacia la fase inmediatamente anterior? Esta decisión quedará auditada."
                            data-confirm-action-label="Sí, retroceder fase"
                            class="inline-flex min-h-11 items-center rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950 hover:bg-amber-100"
                        >
                            Retroceder a {{ $project->current_phase->previous()?->label() }}
                        </button>
                    </form>
                @endif
            </section>
        @endif

        @php($closedSnapshots = array_values(array_filter($readiness->phasesSummary, static fn (array $step): bool => $step['snapshot'] !== null)))
        @if ($closedSnapshots !== [])
            <section aria-label="Fases aprobadas e instantáneas históricas" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
                <h2 class="text-lg font-semibold text-slate-950">Fases aprobadas e instantáneas históricas</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($closedSnapshots as $closedStep)
                        @php($snap = $closedStep['snapshot'])
                        <article class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-4 text-sm space-y-2">
                            <h3 class="font-semibold text-emerald-950">
                                {{ $closedStep['phase']->order() }}. {{ $closedStep['phase']->label() }}
                            </h3>
                            <p class="text-xs text-slate-700">
                                Aprobada por <span class="font-semibold">{{ $snap['approved_by_name'] ?? 'PMO' }}</span>
                                ({{ $snap['approved_at'] ?? '' }})
                            </p>
                            @if (! empty($snap['comment']))
                                <p class="text-slate-800">{{ $snap['comment'] }}</p>
                            @endif
                            @if (! empty($snap['artifacts']['charter']) && is_array($snap['artifacts']['charter']))
                                <p class="text-xs text-slate-800">
                                    <span class="font-semibold">Acta:</span>
                                    {{ \App\Enums\CharterStatus::tryFrom((string) ($snap['artifacts']['charter']['status'] ?? ''))?->label() ?? '—' }}
                                    (versión {{ $snap['artifacts']['charter']['version'] ?? '—' }}) · Sponsor: {{ $snap['artifacts']['charter']['sponsor_name'] ?? '—' }}
                                </p>
                            @endif
                            @if (isset($snap['artifacts']['stakeholders']) && is_array($snap['artifacts']['stakeholders']))
                                <p class="text-xs text-slate-800"><span class="font-semibold">Interesados registrados:</span> {{ count($snap['artifacts']['stakeholders']) }}</p>
                            @endif
                            @if (! empty($snap['artifacts']['baseline']) && is_array($snap['artifacts']['baseline']))
                                <p class="text-xs text-slate-800">
                                    <span class="font-semibold">Líneas base congeladas:</span>
                                    {{ count($snap['artifacts']['baseline']['scope'] ?? []) }} elementos de alcance ·
                                    {{ count($snap['artifacts']['baseline']['schedule'] ?? []) }} actividades ·
                                    costo $ {{ number_format((float) ($snap['artifacts']['baseline']['cost']['total'] ?? 0), 2) }}
                                </p>
                            @endif
                            @if (! empty($snap['artifacts']['tasks']) && is_array($snap['artifacts']['tasks']))
                                <p class="text-xs text-slate-800">
                                    <span class="font-semibold">Resumen de ejecución:</span>
                                    {{ $snap['artifacts']['tasks']['total'] ?? 0 }} tareas ·
                                    avance ponderado {{ number_format((float) ($snap['artifacts']['tasks']['progress_weighted'] ?? 0), 1) }} % ·
                                    {{ number_format((float) ($snap['artifacts']['work']['hours_total'] ?? 0), 2) }} h ·
                                    costo real $ {{ number_format((float) ($snap['artifacts']['work']['cost_total'] ?? 0), 2) }} ·
                                    incidentes abiertos {{ $snap['artifacts']['incidents']['open'] ?? 0 }}
                                </p>
                            @endif
                            @if (isset($snap['artifacts']['baseline_versions']) && is_array($snap['artifacts']['baseline_versions']))
                                @php($control = $snap['artifacts'])
                                <p class="text-xs text-slate-800">
                                    <span class="font-semibold">Resumen de seguimiento y control:</span>
                                    @if (! empty($control['measurement']))
                                        última medición al {{ $control['measurement']['cutoff_date'] }}
                                        (CPI {{ $control['measurement']['cpi'] !== null ? number_format((float) $control['measurement']['cpi'], 2) : 'no calculable' }},
                                        SPI {{ $control['measurement']['spi'] !== null ? number_format((float) $control['measurement']['spi'], 2) : 'no calculable' }}) ·
                                    @else
                                        sin mediciones guardadas ·
                                    @endif
                                    {{ count($control['baseline_versions']) }} versiones de línea base ·
                                    {{ count($control['change_requests'] ?? []) }} solicitudes de cambio ·
                                    {{ count($control['risks'] ?? []) }} riesgos ·
                                    {{ count($control['lessons'] ?? []) }} lecciones
                                </p>
                            @endif
                            @if (array_key_exists('summary', $snap['artifacts'] ?? []) && array_key_exists('report', $snap['artifacts']))
                                @php($closure = $snap['artifacts'])
                                <p class="text-xs text-slate-800">
                                    <span class="font-semibold">Resumen de cierre:</span>
                                    @if ($closure['report'])
                                        informe final generación {{ $closure['report']['generation'] }} ·
                                    @else
                                        sin informe final ·
                                    @endif
                                    {{ count($closure['lessons'] ?? []) }} lecciones
                                    ({{ count(array_filter($closure['lessons'] ?? [], static fn (array $lesson): bool => ! empty($lesson['shared']))) }} compartidas con el portafolio)
                                    @if (! empty($closure['summary']['text'])) · «{{ $closure['summary']['text'] }}» @endif
                                </p>
                            @endif
                            @if (! empty($snap['deliverables']) && is_array($snap['deliverables']))
                                <ul class="list-disc space-y-1 pl-5 text-xs text-slate-800">
                                    @foreach ($snap['deliverables'] as $snapDeliverable)
                                        <li>
                                            {{ $snapDeliverable['name'] ?? '' }}
                                            ({{ ! empty($snapDeliverable['completed']) ? 'Completado' : 'No completado' }})
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-label="Historial de aprobaciones y transiciones" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <h2 class="text-lg font-semibold text-slate-950">Historial de transiciones de fase</h2>

            @if ($transitions->isEmpty())
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-700">
                    Este proyecto aún no registra solicitudes ni aprobaciones de transición entre fases.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="sr-only">Registro histórico cronológico de solicitudes, aprobaciones, rechazos y retrocesos de fase</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-3 py-3 font-semibold">Fecha solicitud</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Transición</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Estado</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Responsables</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Comentarios</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 align-top">
                            @foreach ($transitions as $transition)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-xs text-slate-800">
                                        {{ $transition->requested_at->format('Y-m-d H:i') }} UTC
                                    </td>
                                    <td class="px-3 py-3 text-slate-900">
                                        <span class="font-semibold">{{ $transition->transition_type->label() }}</span>
                                        <span class="block text-xs text-slate-700">
                                            {{ $transition->from_phase->label() }} → {{ $transition->to_phase?->label() ?? 'Archivo final' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-900">
                                            {{ $transition->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-800">
                                        <p><span class="font-semibold">Solicita:</span> {{ $transition->requested_by_name }}</p>
                                        @if ($transition->reviewed_by_name)
                                            <p><span class="font-semibold">Resuelve:</span> {{ $transition->reviewed_by_name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-xs text-slate-800 space-y-1">
                                        <p><span class="font-semibold">Solicitud:</span> {{ $transition->request_comment }}</p>
                                        @if ($transition->decision_comment)
                                            <p><span class="font-semibold">Decisión:</span> {{ $transition->decision_comment }}</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <dialog
        id="confirm-phase-action-dialog"
        aria-labelledby="confirm-phase-action-title"
        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl"
    >
        <h2 id="confirm-phase-action-title" class="text-lg font-bold text-slate-950">
            Confirmar decisión formal de fase
        </h2>
        <p data-confirm-message class="mt-2 text-sm text-slate-700">
            ¿Deseas confirmar esta decisión?
        </p>

        <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-3">
            <button
                type="submit"
                value="cancel"
                autofocus
                class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100"
            >
                Cancelar
            </button>
            <button
                type="submit"
                value="confirm"
                data-confirm-accept
                class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
            >
                Confirmar
            </button>
        </form>
    </dialog>
@endsection
