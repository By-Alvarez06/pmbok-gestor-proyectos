@extends('layouts.app')

@section('title', 'Planificación · '.$project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Plan del proyecto</h1>
            <p class="mt-2 text-sm text-slate-700">Las líneas base de alcance, cronograma y costo se congelan cuando la PMO aprueba el paso a Ejecución.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])

        @error('plan')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: el plan queda bloqueado hasta que se resuelva.</p>
        @elseif ($project->isArchived())
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">El proyecto está archivado: el plan se muestra en solo lectura.</p>
        @elseif ($project->current_phase !== \App\Enums\ProjectPhase::Planificacion)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                @if ($project->current_phase->order() > \App\Enums\ProjectPhase::Planificacion->order())
                    Las líneas base están congeladas{{ $baselineApprovedAt ? ' desde '.$baselineApprovedAt : '' }}; el plan se conserva en solo lectura. Los cambios posteriores se tramitan como solicitudes de cambio.
                @else
                    El plan se podrá elaborar cuando el proyecto llegue a la fase de Planificación.
                @endif
            </p>
        @endif

        <section aria-labelledby="enfoque-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 id="enfoque-titulo" class="text-lg font-semibold text-slate-950">Enfoque de desarrollo</h2>
            @if ($canEdit)
                <form method="POST" action="{{ route('projects.plan.approach', $project) }}" novalidate class="space-y-5">
                    @csrf
                    @method('PUT')
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-900">Enfoque <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-3">
                            @foreach ($approaches as $approach)
                                <label class="flex min-h-11 cursor-pointer flex-col rounded-lg border border-slate-300 p-3 text-sm has-[:checked]:border-slate-900 has-[:checked]:bg-slate-50">
                                    <span class="flex items-center gap-2 font-semibold text-slate-950">
                                        <input type="radio" name="approach" value="{{ $approach->value }}" class="size-5" @checked(old('approach', $plan->approach?->value) === $approach->value)
                                               @error('approach') aria-invalid="true" @enderror>
                                        {{ $approach->label() }}
                                    </span>
                                    <span class="mt-1 text-slate-700">{{ $approach->description() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('approach')<p role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-form-field name="approach_rationale" label="Justificación del enfoque" type="textarea" :required="true" hint="Entre 5 y 1000 caracteres." :value="$plan->approach_rationale" />
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Guardar enfoque</button>
                </form>
            @elseif ($plan->approach)
                <p class="text-sm text-slate-900"><span class="font-semibold">{{ $plan->approach->label() }}.</span> {{ $plan->approach_rationale }}</p>
            @else
                <p class="text-sm text-slate-700">Aún no se ha definido el enfoque de desarrollo.</p>
            @endif
        </section>

        <section aria-labelledby="secciones-titulo" class="space-y-3">
            <h2 id="secciones-titulo" class="text-lg font-semibold text-slate-950">Secciones del plan</h2>
            <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($sections as $section)
                    @php($count = count($plan->items($section)))
                    <li class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <h3 class="text-base font-semibold text-slate-950">{{ $section->label() }}</h3>
                        <p class="mt-1 text-sm text-slate-700">{{ $section->description() }}</p>
                        <p class="mt-2 text-sm font-semibold text-slate-900">{{ $count }} {{ $count === 1 ? 'registro' : 'registros' }}</p>
                        @if ($section === \App\Enums\PlanSection::Presupuesto && $count > 0)
                            <p class="text-sm text-slate-800">Total: $ {{ number_format($plan->budgetTotal(), 2) }}</p>
                        @endif
                        @if ($section === \App\Enums\PlanSection::Riesgos && $count > 0)
                            <p class="text-sm text-slate-800">Alto: {{ $risksByLevel['alto'] }} · Medio: {{ $risksByLevel['medio'] }} · Bajo: {{ $risksByLevel['bajo'] }}</p>
                        @endif
                        <a href="{{ route('projects.plan.section', [$project, $section]) }}"
                           class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            {{ $canEdit ? 'Gestionar' : 'Consultar' }}<span class="sr-only"> {{ $section->label() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="cumplimiento-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 id="cumplimiento-titulo" class="text-lg font-semibold text-slate-950">Cumplimiento de los entregables de la fase</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($completeness as $code => $state)
                    <li class="flex flex-wrap items-center gap-2">
                        <span aria-hidden="true">{{ $state['done'] ? '✔' : '○' }}</span>
                        <span class="font-medium text-slate-950">{{ $templateNames[$code] ?? $code }}</span>
                        <span class="text-slate-700">· {{ $state['done'] ? 'Completado' : 'Pendiente' }} · {{ $state['note'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
