@extends('layouts.app')

@section('title', 'CMI del portafolio | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">Cuadro de mando del portafolio</h1>
            <p class="mt-2 text-sm text-slate-700">
                {{ $cmi->total }} {{ $cmi->total === 1 ? 'proyecto' : 'proyectos' }} ·
                {{ count($cmi->alerts) }} con alertas · {{ $cmi->pendingTransitions }} {{ $cmi->pendingTransitions === 1 ? 'solicitud de paso pendiente' : 'solicitudes de paso pendientes' }}
            </p>
            <p class="mt-3 flex flex-wrap gap-3 text-sm">
                <a href="{{ route('cmi.portfolio.export', 'pdf') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold text-slate-900 hover:bg-slate-100">Exportar a PDF</a>
                <a href="{{ route('cmi.portfolio.export', 'excel') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold text-slate-900 hover:bg-slate-100">Exportar a Excel</a>
                <a href="{{ route('admin.scorecard.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 font-semibold text-slate-900 hover:bg-slate-100">Configurar metas y umbrales</a>
            </p>
        </div>

        @if ($cmi->total === 0)
            <section aria-labelledby="sin-proyectos" class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center">
                <h2 id="sin-proyectos" class="text-base font-semibold text-slate-950">Aún no hay proyectos en el portafolio</h2>
                <p class="mt-2 text-sm text-slate-700">Registra el primero desde la administración de proyectos para ver aquí su resumen.</p>
            </section>
        @else
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="px-4 py-3 text-left text-base font-semibold text-slate-950">Proyectos por fase</caption>
                        <thead class="bg-slate-50"><tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Fase</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Proyectos</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($cmi->byPhase as $phaseKey => $count)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ \App\Enums\ProjectPhase::tryFrom($phaseKey)?->label() ?? 'Archivados' }}</th>
                                    <td class="px-4 py-3">{{ $count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <caption class="px-4 py-3 text-left text-base font-semibold text-slate-950">Proyectos por gerente</caption>
                        <thead class="bg-slate-50"><tr>
                            <th scope="col" class="px-4 py-3 font-semibold">Gerente</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Proyectos</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Con alertas</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($cmi->byManager as $row)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-medium text-slate-950">{{ $row['manager'] }}</th>
                                    <td class="px-4 py-3">{{ $row['total'] }}</td>
                                    <td class="px-4 py-3">{{ $row['alerts'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <section aria-labelledby="alertas-titulo" class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="alertas-titulo" class="text-lg font-semibold text-slate-950">Proyectos con alertas</h2>
                @if ($cmi->alerts === [])
                    <p class="text-sm text-slate-700">Ningún proyecto activo tiene alertas: todos están en verde.</p>
                @else
                    <ul class="space-y-3 text-sm">
                        @foreach ($cmi->alerts as $alert)
                            <li class="flex flex-wrap items-center gap-3 rounded-lg border border-slate-200 p-3">
                                <x-health-badge :status="$alert->health" />
                                <a href="{{ route('projects.cmi.show', $alert->project) }}" class="font-semibold text-blue-900 underline underline-offset-2">
                                    {{ $alert->project->code }} · {{ $alert->project->name }}
                                </a>
                                <span class="text-slate-700">{{ $alert->phase->label() }} · {{ $alert->daysInPhase }} días · {{ $alert->worstReason() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @include('cmi.partials.portfolio-board', ['board' => $board])
        @endif
    </div>
@endsection
