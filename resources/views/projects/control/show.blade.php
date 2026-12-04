@extends('layouts.app')

@section('title', 'Seguimiento y control · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $money = static fn (?float $value): string => $value === null ? 'No calculable' : ($value < 0 ? '-$ ' : '$ ').number_format(abs($value), 2);
    $index = static fn (?float $value): string => $value === null ? 'No calculable' : number_format($value, 2);
    $day = $cutoff->format('Y-m-d');
    $rows = $values === null ? [] : [
        ['Presupuesto total (BAC)', $money($values['bac']), 'Presupuesto de la línea base vigente (versión '.$values['baseline_version'].').'],
        ['Valor planificado (PV)', $money($values['pv']), 'Valor del trabajo que debería estar hecho a la fecha de corte.'],
        ['Valor ganado (EV)', $money($values['ev']), 'Valor del trabajo realmente hecho: avance ponderado × BAC.'],
        ['Costo real (AC)', $money($values['ac']), 'Costo registrado en la ejecución hasta la fecha de corte.'],
        ['Variación de costo (CV)', $money($values['cv']), 'EV − AC. Negativo: se gastó más de lo que se ganó.'],
        ['Variación de cronograma (SV)', $money($values['sv']), 'EV − PV. Negativo: el proyecto va atrasado.'],
        ['Índice de desempeño de costo (CPI)', $index($values['cpi']), 'EV / AC. Menor que 1: el costo supera lo ganado.'],
        ['Índice de desempeño de cronograma (SPI)', $index($values['spi']), 'EV / PV. Menor que 1: el avance es menor al planificado.'],
        ['Estimación a la conclusión (EAC)', $money($values['eac']), 'BAC / CPI. Costo total proyectado si el desempeño continúa igual.'],
        ['Estimación para terminar (ETC)', $money($values['etc']), 'EAC − AC. Costo que falta para terminar.'],
        ['Variación a la conclusión (VAC)', $money($values['vac']), 'BAC − EAC. Negativo: se prevé superar el presupuesto.'],
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Seguimiento y control</h1>
            <p class="mt-2 text-sm text-slate-700">Desempeño del proyecto frente a la línea base vigente con la técnica de valor ganado.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @error('control')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: el seguimiento queda en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                El seguimiento está en solo lectura (solo el gerente asignado lo modifica, con el proyecto activo y en la fase Seguimiento y control).
            </p>
        @endif

        <section aria-labelledby="corte-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 id="corte-titulo" class="text-lg font-semibold text-slate-950">Fecha de corte</h2>
            <form method="GET" action="{{ route('projects.control.show', $project) }}" class="mt-3 flex flex-wrap items-end gap-3">
                <div>
                    <label for="corte" class="block text-sm font-semibold text-slate-900">Calcular a la fecha</label>
                    <input id="corte" name="corte" type="date" value="{{ $day }}" max="{{ now()->format('Y-m-d') }}" class="{{ $control }}"
                           @if ($cutoffError) aria-invalid="true" aria-describedby="corte-error" @endif>
                    @if ($cutoffError)
                        <p id="corte-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $cutoffError }}</p>
                    @endif
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Calcular</button>
            </form>
        </section>

        @if ($values === null)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                Este proyecto no tiene línea base congelada, así que no se puede medir el valor ganado.
            </p>
        @else
            <section aria-labelledby="semaforos-titulo" class="space-y-3">
                <h2 id="semaforos-titulo" class="text-lg font-semibold text-slate-950">Semáforos de desempeño al {{ $day }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-control-semaforo label="Costo (CPI)" :value="$values['cpi']" :status="$values['cpi_status']" :text="$cpiText" />
                    <x-control-semaforo label="Cronograma (SPI)" :value="$values['spi']" :status="$values['spi_status']" :text="$spiText" />
                </div>
            </section>

            <section aria-labelledby="valores-titulo" class="space-y-3">
                <h2 id="valores-titulo" class="text-lg font-semibold text-slate-950">Valor ganado al {{ $day }}</h2>
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Indicadores de valor ganado a la fecha de corte {{ $day }}</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Indicador</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Valor</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Cómo leerlo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-800">
                            @foreach ($rows as [$name, $value, $hint])
                                <tr>
                                    <th scope="row" class="px-4 py-3 align-top font-medium">{{ $name }}</th>
                                    <td class="px-4 py-3 align-top font-semibold">{{ $value }}</td>
                                    <td class="px-4 py-3 align-top">{{ $hint }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($canEdit)
                    <form method="POST" action="{{ route('projects.control.measurements.store', $project) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="hidden" name="cutoff_date" value="{{ $day }}">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">Registrar medición al {{ $day }}</button>
                        @error('cutoff_date')
                            <p role="alert" class="text-sm font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </form>
                @endif
            </section>
        @endif

        <section aria-labelledby="historial-titulo" class="space-y-3">
            <h2 id="historial-titulo" class="text-lg font-semibold text-slate-950">Mediciones guardadas ({{ count($measurements) }})</h2>
            @if ($measurements === [])
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-700">Aún no hay mediciones guardadas. Registra una para completar el entregable de valor ganado.</div>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Mediciones de valor ganado guardadas, de la más reciente a la más antigua</caption>
                        <thead class="bg-slate-50 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Fecha de corte</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Línea base</th>
                                <th scope="col" class="px-4 py-3 font-semibold">PV</th>
                                <th scope="col" class="px-4 py-3 font-semibold">EV</th>
                                <th scope="col" class="px-4 py-3 font-semibold">AC</th>
                                <th scope="col" class="px-4 py-3 font-semibold">CPI</th>
                                <th scope="col" class="px-4 py-3 font-semibold">SPI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-800">
                            @foreach ($measurements as $measurement)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-medium"><a href="{{ route('projects.control.show', [$project, 'corte' => $measurement->cutoff_date]) }}" class="text-blue-900 underline underline-offset-2">{{ $measurement->cutoff_date }}</a></th>
                                    <td class="px-4 py-3">Versión {{ $measurement->baseline_version }}</td>
                                    <td class="px-4 py-3">{{ $money($measurement->pv) }}</td>
                                    <td class="px-4 py-3">{{ $money($measurement->ev) }}</td>
                                    <td class="px-4 py-3">{{ $money($measurement->ac) }}</td>
                                    <td class="px-4 py-3">{{ $index($measurement->cpi) }}@if ($measurement->cpi_status) ({{ \App\Enums\HealthStatus::from($measurement->cpi_status)->label() }})@endif</td>
                                    <td class="px-4 py-3">{{ $index($measurement->spi) }}@if ($measurement->spi_status) ({{ \App\Enums\HealthStatus::from($measurement->spi_status)->label() }})@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
