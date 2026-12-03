@extends('layouts.app')

@section('title', $section->label().' · '.$project->name.' | Gestor PMBOK')

@php
    $display = static function (array $field, array $item): string {
        $value = $item[$field['name']] ?? null;

        return match ($field['type']) {
            'checkbox' => $value ? 'Sí' : 'No',
            'select' => (string) ($field['options'][(string) $value] ?? ($value ?? '—')),
            'multiselect' => $value ? implode(', ', array_map(fn ($id) => $field['options'][$id] ?? '(eliminado)', (array) $value)) : '—',
            'number' => $value === null ? '—' : '$ '.number_format((float) $value, 2),
            default => (string) ($value ?? '—'),
        };
    };
    $isRisks = $section === \App\Enums\PlanSection::Riesgos;
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">{{ $section->label() }}</h1>
            <p class="mt-2 text-sm text-slate-700">{{ $section->description() }}</p>
            <p class="mt-2 text-sm"><a href="{{ route('projects.plan.show', $project) }}" class="font-semibold text-blue-900 underline underline-offset-2">← Volver al plan</a></p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])

        @error('plan')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @unless ($canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El plan está en solo lectura (solo el gerente asignado lo edita, mientras el proyecto está en Planificación y sin una solicitud de paso pendiente).
            </p>
        @endunless

        @if ($section === \App\Enums\PlanSection::Cronograma)
            @include('projects.plan._gantt', ['items' => $items])
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">{{ ucfirst($section->itemLabel()) }}s registrados: {{ count($items) }}</h2>

            @if ($items === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">
                    Aún no hay registros en esta sección. {{ $canEdit ? 'Usa el formulario de abajo para añadir el primero.' : '' }}
                </div>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="sr-only">{{ $section->label() }}</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                @foreach ($fields as $field)
                                    <th scope="col" class="px-4 py-3 font-semibold">{{ $field['label'] }}</th>
                                @endforeach
                                @if ($isRisks)
                                    <th scope="col" class="px-4 py-3 font-semibold">Severidad</th>
                                @endif
                                @if ($canEdit)
                                    <th scope="col" class="px-4 py-3 font-semibold">Acciones</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($items as $item)
                                <tr>
                                    @foreach ($fields as $field)
                                        <td class="px-4 py-3 align-top">{{ $display($field, $item) }}</td>
                                    @endforeach
                                    @if ($isRisks)
                                        @php($level = \App\Enums\RiskLevel::fromSeverity((int) $item['severity']))
                                        <td class="px-4 py-3 align-top font-semibold">{{ $item['severity'] }} · {{ $level->label() }}</td>
                                    @endif
                                    @if ($canEdit)
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex flex-wrap gap-2">
                                                <a href="{{ route('projects.plan.section', [$project, $section, 'editar' => $item['id']]) }}#formulario"
                                                   class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-900 hover:bg-slate-100">Editar</a>
                                                <form method="POST" action="{{ route('projects.plan.item.destroy', [$project, $section, $item['id']]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            data-confirm-dialog="confirm-plan-dialog"
                                                            data-confirm-text="Se eliminará este registro del plan. La acción queda en la bitácora."
                                                            data-confirm-action-label="Eliminar"
                                                            class="inline-flex min-h-10 items-center rounded-lg border border-rose-300 px-3 py-1.5 font-semibold text-rose-800 hover:bg-rose-50">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($section === \App\Enums\PlanSection::Presupuesto)
                            <tfoot class="bg-slate-50 font-semibold text-slate-950">
                                <tr>
                                    <th scope="row" colspan="2" class="px-4 py-3">Total</th>
                                    <td class="px-4 py-3" colspan="{{ $canEdit ? 2 : 1 }}">$ {{ number_format($plan->budgetTotal(), 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                @if ($section === \App\Enums\PlanSection::Presupuesto && $project->planned_budget !== null && $plan->budgetTotal() > $project->planned_budget)
                    <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                        Aviso: el total ($ {{ number_format($plan->budgetTotal(), 2) }}) supera el presupuesto preliminar del proyecto ($ {{ number_format($project->planned_budget, 2) }}).
                    </p>
                @endif
            @endif
        </section>

        @if ($canEdit)
            <section id="formulario" aria-labelledby="formulario-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="formulario-titulo" class="text-lg font-semibold text-slate-950">{{ $editing ? 'Editar '.$section->itemLabel() : 'Añadir '.$section->itemLabel() }}</h2>

                @if ($section === \App\Enums\PlanSection::Raci && $plan->teamOptions() === [])
                    <p class="text-sm text-slate-800">Primero registra a los miembros del equipo en la sección <a href="{{ route('projects.plan.section', [$project, 'equipo']) }}" class="font-semibold text-blue-900 underline">Equipo</a>.</p>
                @else
                    <form method="POST" novalidate class="space-y-5"
                          action="{{ $editing ? route('projects.plan.item.update', [$project, $section, $editing['id']]) : route('projects.plan.item.store', [$project, $section]) }}">
                        @csrf
                        @if ($editing) @method('PUT') @endif
                        @foreach ($fields as $field)
                            @include('projects.plan._field', ['field' => $field, 'value' => $editing[$field['name']] ?? null])
                        @endforeach
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                {{ $editing ? 'Guardar cambios' : 'Añadir' }}
                            </button>
                            @if ($editing)
                                <a href="{{ route('projects.plan.section', [$project, $section]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Cancelar edición</a>
                            @endif
                        </div>
                    </form>
                @endif
            </section>
        @endif
    </div>

    <x-confirm-dialog id="confirm-plan-dialog" title="Confirmar eliminación" />
@endsection
