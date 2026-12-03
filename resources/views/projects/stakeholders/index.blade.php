@extends('layouts.app')

@section('title', 'Interesados · '.$project->name.' | Gestor PMBOK')

@php
    use App\Enums\StakeholderQuadrant;

    $quadrantStyles = [
        'mantener_satisfecho' => ['border-amber-300 bg-amber-50', '◆'],
        'gestionar_de_cerca' => ['border-rose-300 bg-rose-50', '★'],
        'monitorear' => ['border-slate-300 bg-slate-50', '○'],
        'mantener_informado' => ['border-sky-300 bg-sky-50', '●'],
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
                <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Interesados del proyecto</h1>
                <p class="mt-2 text-sm text-slate-700">{{ $stakeholders->count() }} {{ $stakeholders->count() === 1 ? 'interesado registrado' : 'interesados registrados' }}.</p>
            </div>
            @if ($canManage)
                <a href="{{ route('projects.stakeholders.create', $project) }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Registrar interesado
                </a>
            @endif
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])

        @error('initiation')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @include('projects.partials.phase-stepper', ['project' => $project, 'readiness' => $readiness])

        @if ($hasPendingTransition)
            <div role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                Hay una solicitud de paso de fase pendiente de la PMO: el registro de interesados queda bloqueado hasta que se resuelva.
            </div>
        @endif

        @if ($stakeholders->isEmpty())
            <section aria-labelledby="sin-interesados" class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center">
                <h2 id="sin-interesados" class="text-base font-semibold text-slate-950">Aún no hay interesados registrados</h2>
                <p class="mt-2 text-sm text-slate-700">Registra a las personas y grupos que influyen en el proyecto o se ven afectados por él. Indica su poder e interés y el sistema los ubicará en la matriz.</p>
            </section>
        @else
            <section aria-labelledby="matriz-titulo" class="space-y-3">
                <h2 id="matriz-titulo" class="text-lg font-semibold text-slate-950">Matriz de poder e interés</h2>
                <p class="text-sm text-slate-700">Filas: poder (alto arriba). Columnas: interés (bajo a la izquierda, alto a la derecha).</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['mantener_satisfecho', 'gestionar_de_cerca', 'monitorear', 'mantener_informado'] as $key)
                        @php
                            $quadrant = StakeholderQuadrant::from($key);
                            [$style, $icon] = $quadrantStyles[$key];
                            $members = $quadrants[$key];
                        @endphp
                        <section aria-labelledby="cuadrante-{{ $key }}" class="rounded-xl border p-4 {{ $style }}">
                            <h3 id="cuadrante-{{ $key }}" class="text-base font-semibold text-slate-950">
                                <span aria-hidden="true">{{ $icon }}</span> {{ $quadrant->label() }}
                                <span class="font-normal text-slate-700">({{ $members->count() }})</span>
                            </h3>
                            <p class="text-sm text-slate-700">{{ $quadrant->description() }}</p>
                            @if ($members->isEmpty())
                                <p class="mt-2 text-sm italic text-slate-700">Sin interesados en este cuadrante.</p>
                            @else
                                <ul class="mt-2 list-inside list-disc text-sm text-slate-900">
                                    @foreach ($members as $member)
                                        <li>{{ $member->name }} <span class="text-slate-700">· {{ $member->role }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endforeach
                </div>
            </section>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="px-4 py-3 text-left text-base font-semibold text-slate-950">Registro de interesados</caption>
                    <thead class="bg-slate-50 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Nombre</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Rol</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Poder</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Interés</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Cuadrante</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Estrategia</th>
                            @if ($canManage)
                                <th scope="col" class="px-4 py-3 font-semibold">Acciones</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($stakeholders as $stakeholder)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-950">
                                    {{ $stakeholder->name }}
                                    @if ($stakeholder->organization)
                                        <span class="block text-xs font-normal text-slate-700">{{ $stakeholder->organization }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $stakeholder->role }}</td>
                                <td class="px-4 py-3">{{ $stakeholder->power->label() }}</td>
                                <td class="px-4 py-3">{{ $stakeholder->interest->label() }}</td>
                                <td class="px-4 py-3">{{ $stakeholder->quadrant()->label() }}</td>
                                <td class="px-4 py-3">{{ $stakeholder->engagement_strategy }}</td>
                                @if ($canManage)
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('projects.stakeholders.edit', [$project, $stakeholder]) }}"
                                               class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-900 hover:bg-slate-100">
                                                Editar<span class="sr-only"> a {{ $stakeholder->name }}</span>
                                            </a>
                                            <form method="POST" action="{{ route('projects.stakeholders.destroy', [$project, $stakeholder]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        data-confirm-dialog="confirm-stakeholder-dialog"
                                                        data-confirm-text="Se eliminará a {{ $stakeholder->name }} del registro de interesados. Esta acción queda registrada en la bitácora."
                                                        data-confirm-action-label="Eliminar interesado"
                                                        class="inline-flex min-h-10 items-center rounded-lg border border-rose-300 px-3 py-1.5 font-semibold text-rose-800 hover:bg-rose-50">
                                                    Eliminar<span class="sr-only"> a {{ $stakeholder->name }}</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-confirm-dialog id="confirm-stakeholder-dialog" title="Confirmar eliminación" />
@endsection
