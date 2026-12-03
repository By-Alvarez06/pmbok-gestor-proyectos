@extends('layouts.app')

@section('title', 'Proyectos | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
                    Proyectos
                </h1>
                <p class="mt-1 text-sm text-slate-700">
                    @if ($isReadOnlyObserver)
                        Consulta global del portafolio en modo de solo lectura.
                    @else
                        Proyectos asignados bajo tu responsabilidad de gestión.
                    @endif
                </p>
            </div>
            @if ($isReadOnlyObserver)
                <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                    Modo solo lectura
                </span>
            @endif
        </div>

        @if ($projects->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <h2 class="text-lg font-semibold text-slate-950">No hay proyectos disponibles</h2>
                <p class="mt-2 text-sm text-slate-700">
                    Actualmente no cuentas con proyectos visibles asignados a tu perfil.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Listado de proyectos accesibles según tu rol y asignación</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Código</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Nombre del proyecto</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Gerente asignado</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($projects as $project)
                            <tr>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    {{ $project->code }}
                                </td>
                                <td class="px-4 py-3.5 font-medium text-slate-950">
                                    {{ $project->name }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">
                                    {{ $project->manager->name ?? 'Sin asignar' }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800 capitalize">
                                        {{ $project->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('projects.show', $project) }}"
                                       class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                                        Ver proyecto
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                {{ $projects->links() }}
            </div>
        @endif
    </div>
@endsection
