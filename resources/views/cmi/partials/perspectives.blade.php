@foreach ($scorecard->byPerspective() as $perspectiveKey => $results)
    <section aria-labelledby="persp-{{ $perspectiveKey }}" class="space-y-3">
        <h2 id="persp-{{ $perspectiveKey }}" class="text-lg font-semibold text-slate-950">Perspectiva {{ \App\Enums\CmiPerspective::from($perspectiveKey)->label() }}</h2>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Indicadores de la perspectiva {{ \App\Enums\CmiPerspective::from($perspectiveKey)->label() }}</caption>
                <thead class="bg-slate-50 text-slate-900">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Indicador</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Valor</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Meta</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Tendencia</th>
                        <th scope="col" class="px-4 py-3 font-semibold">Umbrales</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($results as $result)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ $result->definition->name }}</th>
                            <td class="px-4 py-3 font-semibold">{{ $result->display() }}</td>
                            <td class="px-4 py-3">{{ $result->definition->format($result->definition->target) }}</td>
                            <td class="px-4 py-3"><x-indicator-badge :status="$result->status" /></td>
                            <td class="px-4 py-3">
                                <span class="flex items-center gap-2">
                                    @if (count($result->series) >= 2)
                                        @include('cmi.partials.sparkline', ['series' => $result->series, 'name' => $result->definition->name, 'trend' => $result->trend])
                                    @endif
                                    <span>{{ $result->trend }}@if ($result->delta !== null) ({{ $result->delta > 0 ? '+' : '' }}{{ number_format($result->delta, 2, ',', '') }})@endif</span>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $result->definition->directionLabel() }}. {{ $result->definition->thresholdText() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endforeach

@php($withSeries = array_values(array_filter($scorecard->indicators, fn ($r) => count($r->series) > 0)))
<section aria-labelledby="historial-titulo" class="space-y-3">
    <h2 id="historial-titulo" class="text-lg font-semibold text-slate-950">Historial de los indicadores</h2>
    @if ($withSeries === [])
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-700">Aún no hay historial suficiente: guarda mediciones de valor ganado o registra valoraciones y capacitaciones para ver la tendencia.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Valores históricos de cada indicador con su fecha</caption>
                <thead class="bg-slate-50"><tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Indicador</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Fecha</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Valor</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($withSeries as $result)
                        @foreach ($result->series as $point)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium text-slate-950">{{ $result->definition->name }}</th>
                                <td class="px-4 py-2">{{ $point['date'] }}</td>
                                <td class="px-4 py-2">{{ $result->definition->format($point['value']) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
