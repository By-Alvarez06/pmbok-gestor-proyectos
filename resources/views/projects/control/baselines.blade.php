@extends('layouts.app')

@section('title', 'Líneas base · '.$project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Versiones de la línea base</h1>
            <p class="mt-2 text-sm text-slate-700">La versión 1 se congela al salir de Planificación; cada cambio aprobado crea una versión nueva y las anteriores no se modifican.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @if ($versions === [])
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Este proyecto no tiene línea base congelada.</p>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full text-left text-sm">
                    <caption class="sr-only">Historial de versiones de la línea base</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Versión</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Origen</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($versions as $version)
                            <tr>
                                <th scope="row" class="px-4 py-3 font-semibold text-slate-950">
                                    <a href="{{ route('projects.control.baselines.show', [$project, $version['number']]) }}" class="text-blue-900 underline underline-offset-2">Versión {{ $version['number'] }}</a>
                                </th>
                                <td class="px-4 py-3 text-slate-800">
                                    @if ($version['source'] === 'planificacion')
                                        Congelada al cerrar Planificación
                                    @elseif ($version['change_request_id'] && isset($titles[$version['change_request_id']]))
                                        <a href="{{ route('projects.control.changes.show', [$project, $version['change_request_id']]) }}" class="text-blue-900 underline underline-offset-2">{{ $titles[$version['change_request_id']] }}</a>
                                    @else
                                        Cambio aprobado
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($version['number'] === $currentNumber)
                                        <span class="inline-flex rounded-full border border-emerald-400 bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Vigente</span>
                                    @else
                                        <span class="text-slate-700">Reemplazada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
