@extends('layouts.app')

@section('title', 'Informe final · '.$project->name.' | Gestor PMBOK')

@php
    $money = static fn (?float $value): string => $value === null ? 'No calculable' : ($value < 0 ? '-$ ' : '$ ').number_format(abs($value), 2);
    $resultLabel = ['cumplido' => 'Cumplido', 'no_cumplido' => 'No cumplido', 'sin_entregable' => 'Sin entregable asociado'];
    $th = 'px-4 py-3 font-semibold';
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Informe final</h1>
            <p class="mt-2 text-sm text-slate-700">Resultado real del proyecto frente a las líneas base de alcance, cronograma, costo y calidad.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.closure.partials.subnav', ['project' => $project])

        @if (session('status'))
            <p role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-950">{{ session('status') }}</p>
        @endif

        @error('closure')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($project->isArchived())
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">El proyecto está archivado: el informe se muestra tal como quedó al cerrarse.</p>
        @elseif ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de cierre pendiente de la PMO: el informe no se puede regenerar hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">El informe está en solo lectura (solo el gerente asignado lo genera, con el proyecto activo y en la fase Cierre).</p>
        @endif

        @if ($canEdit)
            <form method="POST" action="{{ route('projects.closure.report.generate', $project) }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    {{ $report ? 'Regenerar informe' : 'Generar informe' }}
                </button>
            </form>
        @endif

        @if (! $report)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Aún no se ha generado el informe final.</p>
        @else
            <p class="text-sm text-slate-800">
                Generación {{ $report->generation }} · {{ \Illuminate\Support\Carbon::parse($report->generated_at)->setTimezone(config('app.timezone'))->format('Y-m-d H:i') }} · por {{ $report->generated_by_name }}
                @if ($report->baseline_version) · línea base versión {{ $report->baseline_version }} @else · sin línea base congelada @endif
            </p>

            <section aria-labelledby="alcance-titulo" class="space-y-3">
                <h2 id="alcance-titulo" class="text-lg font-semibold text-slate-950">Alcance</h2>
                <p class="text-sm text-slate-800">{{ $report->scope['delivered'] }} de {{ $report->scope['planned'] }} elementos de alcance entregados y aceptados.</p>
                @if ($report->scope['items'] !== [])
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                        <table class="min-w-full text-left text-sm">
                            <caption class="sr-only">Elementos de alcance de la línea base vigente y su aceptación</caption>
                            <thead class="bg-slate-100 text-slate-900"><tr>
                                <th scope="col" class="{{ $th }}">Elemento</th>
                                <th scope="col" class="{{ $th }}">Aceptación</th>
                                <th scope="col" class="{{ $th }}">Cambio</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($report->scope['items'] as $item)
                                    <tr>
                                        <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $item['code'] ? $item['code'].' · ' : '' }}{{ $item['name'] }}</th>
                                        <td class="px-4 py-3">{{ $item['accepted'] ? 'Aceptado' : 'Sin aceptar' }}</td>
                                        <td class="px-4 py-3">{{ $item['change'] === 'agregado' ? 'Agregado por un cambio aprobado' : 'Original' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if ($report->scope['removed'] !== [])
                    <p class="text-sm text-slate-800">Quitados por cambios aprobados: {{ implode(', ', array_column($report->scope['removed'], 'name')) }}.</p>
                @endif
            </section>

            <section aria-labelledby="cronograma-titulo" class="space-y-3">
                <h2 id="cronograma-titulo" class="text-lg font-semibold text-slate-950">Cronograma</h2>
                @if ($report->schedule === null)
                    <p class="text-sm text-slate-800">Sin datos: faltan actividades en la línea base o tareas registradas.</p>
                @else
                    @php($days = $report->schedule['variance_days'])
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                        <table class="min-w-full text-left text-sm">
                            <caption class="sr-only">Fechas planificadas frente a fechas reales</caption>
                            <thead class="bg-slate-100 text-slate-900"><tr>
                                <th scope="col" class="{{ $th }}">Hito</th>
                                <th scope="col" class="{{ $th }}">Planificado</th>
                                <th scope="col" class="{{ $th }}">Real</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Inicio</th><td class="px-4 py-3">{{ $report->schedule['planned_start'] }}</td><td class="px-4 py-3">{{ $report->schedule['actual_start'] }}</td></tr>
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Fin</th><td class="px-4 py-3">{{ $report->schedule['planned_end'] }}</td><td class="px-4 py-3">{{ $report->schedule['actual_end'] }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-sm font-medium text-slate-900">
                        @if ($days > 0) Retraso de {{ $days }} {{ $days === 1 ? 'día' : 'días' }} frente a lo planificado.
                        @elseif ($days < 0) Adelanto de {{ abs($days) }} {{ abs($days) === 1 ? 'día' : 'días' }} frente a lo planificado.
                        @else Terminó en la fecha planificada. @endif
                    </p>
                @endif
            </section>

            <section aria-labelledby="costo-titulo" class="space-y-3">
                <h2 id="costo-titulo" class="text-lg font-semibold text-slate-950">Costo</h2>
                @if ($report->cost === null)
                    <p class="text-sm text-slate-800">No disponible: el proyecto no tiene línea base congelada.</p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                        <table class="min-w-full text-left text-sm">
                            <caption class="sr-only">Presupuesto original, vigente y costo real</caption>
                            <thead class="bg-slate-100 text-slate-900"><tr>
                                <th scope="col" class="{{ $th }}">Concepto</th>
                                <th scope="col" class="{{ $th }}">Valor</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-200">
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Presupuesto original (versión 1)</th><td class="px-4 py-3">{{ $money($report->cost['original_budget']) }}</td></tr>
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Presupuesto vigente</th><td class="px-4 py-3">{{ $money($report->cost['current_budget']) }}</td></tr>
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Costo real total</th><td class="px-4 py-3">{{ $money($report->cost['actual_cost']) }}</td></tr>
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Variación (vigente − real)</th><td class="px-4 py-3">{{ $money($report->cost['variance']) }} {{ $report->cost['variance'] < 0 ? '(sobrecosto)' : '(dentro del presupuesto)' }}</td></tr>
                                <tr><th scope="row" class="px-4 py-3 font-semibold">Índice de desempeño de costo final (CPI)</th><td class="px-4 py-3">{{ $report->cost['cpi'] === null ? 'No calculable' : number_format($report->cost['cpi'], 2) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section aria-labelledby="calidad-titulo" class="space-y-3">
                <h2 id="calidad-titulo" class="text-lg font-semibold text-slate-950">Calidad</h2>
                @if ($report->quality === [])
                    <p class="text-sm text-slate-800">El plan no define criterios de calidad.</p>
                @else
                    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                        <table class="min-w-full text-left text-sm">
                            <caption class="sr-only">Criterios de calidad del plan y su resultado de aceptación</caption>
                            <thead class="bg-slate-100 text-slate-900"><tr>
                                <th scope="col" class="{{ $th }}">Entregable</th>
                                <th scope="col" class="{{ $th }}">Criterio</th>
                                <th scope="col" class="{{ $th }}">Aceptación</th>
                                <th scope="col" class="{{ $th }}">Resultado</th>
                            </tr></thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($report->quality as $row)
                                    <tr>
                                        <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $row['deliverable'] }}</th>
                                        <td class="px-4 py-3">{{ $row['criterion'] }}</td>
                                        <td class="px-4 py-3">{{ $row['acceptance_criteria'] }}</td>
                                        <td class="px-4 py-3 font-semibold">{{ $resultLabel[$row['result']] ?? $row['result'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section aria-labelledby="versiones-titulo" class="space-y-3">
                <h2 id="versiones-titulo" class="text-lg font-semibold text-slate-950">Versiones de la línea base</h2>
                @if ($report->versions === [])
                    <p class="text-sm text-slate-800">No hay versiones de línea base.</p>
                @else
                    <ul class="list-disc space-y-1 pl-6 text-sm text-slate-900">
                        @foreach ($report->versions as $version)
                            <li>Versión {{ $version['number'] }} — {{ $version['source'] === 'planificacion' ? 'aprobada con la Planificación' : 'creada por una solicitud de cambio aprobada' }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>
@endsection
