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
                        Consulta global del portafolio en modo de solo lectura operativa.
                    @else
                        Proyectos asignados bajo tu responsabilidad de gestión.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($isReadOnlyObserver)
                    <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                        Modo solo lectura
                    </span>
                @endif
                @if ($canCreateProjects)
                    <a href="{{ route('admin.projects.create') }}"
                       class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                        Registrar proyecto
                    </a>
                @endif
            </div>
        </div>

        <section aria-label="Filtros del portafolio" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <form method="GET" action="{{ route('projects.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 sm:items-end">
                <div>
                    <label for="search" class="block text-sm font-semibold text-slate-900">
                        Buscar por código o nombre
                    </label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Ej. PMBOK-301"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2 text-sm text-slate-950"
                    >
                </div>

                <div>
                    <label for="phase" class="block text-sm font-semibold text-slate-900">
                        Fase actual
                    </label>
                    <select
                        id="phase"
                        name="phase"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todas las fases</option>
                        @foreach ($phases as $phaseOption)
                            <option value="{{ $phaseOption->value }}" @selected($filters['phase'] === $phaseOption->value)>
                                {{ $phaseOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($isReadOnlyObserver)
                    <div>
                        <label for="manager_id" class="block text-sm font-semibold text-slate-900">
                            Gerente asignado
                        </label>
                        <select
                            id="manager_id"
                            name="manager_id"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                        >
                            <option value="">Todos los gerentes</option>
                            @foreach ($managers as $managerOption)
                                <option value="{{ $managerOption->getKey() }}" @selected($filters['manager_id'] === (string) $managerOption->getKey())>
                                    {{ $managerOption->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-900">
                        Estado
                    </label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todos</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>
                                {{ $statusOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap gap-3 sm:col-span-2 lg:col-span-4">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Aplicar filtros
                    </button>
                    @if ($filters['search'] !== '' || $filters['phase'] !== '' || $filters['status'] !== '' || $filters['manager_id'] !== '')
                        <a href="{{ route('projects.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Limpiar filtros
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($projects->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <h2 class="text-lg font-semibold text-slate-950">No hay proyectos disponibles</h2>
                <p class="mt-2 text-sm text-slate-700">
                    Ajusta los filtros aplicados o espera a que la PMO registre proyectos asignados a tu perfil.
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
                            <th scope="col" class="px-4 py-3.5 font-semibold">Fase actual</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($projects as $project)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-900">
                                    {{ $project->code }}
                                </td>
                                <td class="px-4 py-3.5 font-medium text-slate-950">
                                    {{ $project->name }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">
                                    {{ $project->manager->name ?? 'Sin asignar' }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-900">
                                    {{ $project->current_phase->label() }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($project->isActive())
                                        <span class="inline-flex rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                            {{ $project->status->label() }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                                            {{ $project->status->label() }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('projects.show', $project) }}"
                                           class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                                            Ver proyecto
                                        </a>
                                        @if ($canCreateProjects && $project->isActive())
                                            <a href="{{ route('admin.projects.edit', $project) }}"
                                               class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                                                Editar
                                            </a>
                                        @endif
                                    </div>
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
