@php
    $money = fn (float $n) => number_format($n, 2, ',', '.');
@endphp
<section aria-labelledby="ranking-titulo" class="space-y-3">
    <h2 id="ranking-titulo" class="text-lg font-semibold text-slate-950">Ranking de salud del portafolio</h2>
    @if ($board->ranking === [])
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-700">No hay proyectos activos para clasificar.</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Proyectos activos ordenados de peor a mejor salud</caption>
                <thead class="bg-slate-50"><tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Puesto</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Proyecto</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Gerente</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Fase</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Salud</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Rojos</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Ámbar</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Puntuación</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($board->ranking as $row)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ $row['position'] }}</th>
                            <td class="px-4 py-3"><a href="{{ route('projects.cmi.show', $row['scorecard']->project) }}" class="font-semibold text-blue-900 underline underline-offset-2">{{ $row['scorecard']->project->code }} · {{ $row['scorecard']->project->name }}</a></td>
                            <td class="px-4 py-3">{{ $row['manager'] }}</td>
                            <td class="px-4 py-3">{{ $row['scorecard']->project->current_phase->label() }}</td>
                            <td class="px-4 py-3"><x-health-badge :status="$row['scorecard']->health" /></td>
                            <td class="px-4 py-3">{{ $row['scorecard']->countWithStatus(\App\Enums\IndicatorStatus::Rojo) }}</td>
                            <td class="px-4 py-3">{{ $row['scorecard']->countWithStatus(\App\Enums\IndicatorStatus::Ambar) }}</td>
                            <td class="px-4 py-3">{{ $row['scorecard']->score() === null ? 'Sin datos' : number_format($row['scorecard']->score(), 2, ',', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section aria-labelledby="presupuesto-titulo" class="space-y-3">
    <h2 id="presupuesto-titulo" class="text-lg font-semibold text-slate-950">Presupuesto total frente al ejecutado</h2>
    <dl class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"><dt class="text-sm font-semibold text-slate-700">Presupuesto (BAC)</dt><dd class="mt-1 text-xl font-bold text-slate-950">{{ $money($board->totalBudget) }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"><dt class="text-sm font-semibold text-slate-700">Ejecutado (AC)</dt><dd class="mt-1 text-xl font-bold text-slate-950">{{ $money($board->totalActual) }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"><dt class="text-sm font-semibold text-slate-700">% ejecutado</dt><dd class="mt-1 text-xl font-bold text-slate-950">{{ $board->executedPercent() === null ? 'Sin datos' : number_format($board->executedPercent(), 1, ',', '').' %' }}</dd></div>
    </dl>
    @if ($board->budgetRows === [])
        <p class="rounded-xl border border-dashed border-slate-300 bg-white p-4 text-sm text-slate-700">Ningún proyecto tiene aún presupuesto base (se congela al aprobar la Planificación).</p>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <caption class="sr-only">Presupuesto y costo real por proyecto</caption>
                <thead class="bg-slate-50"><tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Proyecto</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Presupuesto (BAC)</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Ejecutado (AC)</th>
                    <th scope="col" class="px-4 py-3 font-semibold">% ejecutado</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($board->budgetRows as $row)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ $row['project']->code }} · {{ $row['project']->name }}</th>
                            <td class="px-4 py-3">{{ $money($row['bac']) }}</td>
                            <td class="px-4 py-3">{{ $money($row['ac']) }}</td>
                            <td class="px-4 py-3">{{ $row['percent'] === null ? 'Sin datos' : number_format($row['percent'], 1, ',', '').' %' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($board->withoutBaseline !== [])
        <p class="text-sm text-slate-700">Sin presupuesto base (no entran en los totales):
            @foreach ($board->withoutBaseline as $project){{ $project->code }}{{ ! $loop->last ? ', ' : '' }}@endforeach.
        </p>
    @endif
</section>
