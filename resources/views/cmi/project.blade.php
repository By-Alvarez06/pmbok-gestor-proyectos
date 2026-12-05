@extends('layouts.app')

@section('title', 'CMI · '.$cmi->project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $cmi->project->code }} · {{ $cmi->project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Cuadro de mando del proyecto</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                Salud general: <x-health-badge :status="$scorecard->health" />
                <a href="{{ route('projects.show', $cmi->project) }}" class="font-semibold text-blue-900 underline underline-offset-2">Ver detalle del proyecto</a>
            </p>
            <p class="mt-3 flex flex-wrap gap-3 text-sm">
                <a href="{{ route('projects.cmi.export', [$cmi->project, 'pdf']) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold text-slate-900 hover:bg-slate-100">Exportar a PDF</a>
                <a href="{{ route('projects.cmi.export', [$cmi->project, 'excel']) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold text-slate-900 hover:bg-slate-100">Exportar a Excel</a>
            </p>
        </div>

        @include('cmi.partials.perspectives', ['scorecard' => $scorecard])

        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <dt class="text-sm font-semibold text-slate-700">Fase actual</dt>
                <dd class="mt-1 text-xl font-bold text-slate-950">{{ $cmi->project->isArchived() ? 'Cierre (archivado)' : $cmi->phase->label() }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <dt class="text-sm font-semibold text-slate-700">Tiempo en la fase</dt>
                <dd class="mt-1 text-xl font-bold text-slate-950">{{ $cmi->daysInPhase }} {{ $cmi->daysInPhase === 1 ? 'día' : 'días' }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <dt class="text-sm font-semibold text-slate-700">Entregables obligatorios</dt>
                <dd class="mt-1 text-xl font-bold text-slate-950">{{ $cmi->requiredCompleted }} de {{ $cmi->requiredTotal }} completos</dd>
                <dd class="text-sm text-slate-700">{{ $cmi->requiredPending() }} {{ $cmi->requiredPending() === 1 ? 'pendiente' : 'pendientes' }}</dd>
            </div>
        </dl>

        @if ($cmi->indicators === [])
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El proyecto está archivado: se muestra en solo lectura y no se evalúa el semáforo.
            </p>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="px-4 py-3 text-left text-base font-semibold text-slate-950">Indicadores de salud</caption>
                    <thead class="bg-slate-50 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Indicador</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Valor</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Umbral</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($cmi->indicators as $indicator)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ $indicator->name }}</th>
                                <td class="px-4 py-3"><x-health-badge :status="$indicator->status" /></td>
                                <td class="px-4 py-3">{{ $indicator->value }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $indicator->explanation }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <section aria-labelledby="entregables-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 id="entregables-titulo" class="text-lg font-semibold text-slate-950">Entregables de la fase</h2>
            @if ($cmi->deliverables === [])
                <p class="text-sm text-slate-700">No hay entregables activos configurados para esta fase.</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($cmi->deliverables as $deliverable)
                        <li class="flex flex-wrap items-center gap-2">
                            <span aria-hidden="true">{{ $deliverable['completed'] ? '✔' : '○' }}</span>
                            <span class="font-medium text-slate-950">{{ $deliverable['name'] }}</span>
                            <span class="text-slate-700">· {{ $deliverable['required'] ? 'Obligatorio' : 'Opcional' }} · {{ $deliverable['completed'] ? 'Completado' : 'Pendiente' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @include('cmi.partials.records', ['scorecard' => $scorecard, 'records' => $records])
    </div>
@endsection
