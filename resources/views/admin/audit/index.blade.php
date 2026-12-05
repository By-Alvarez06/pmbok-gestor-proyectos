@extends('layouts.app')

@section('title', 'Bitácora de auditoría | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
                Bitácora de auditoría
            </h1>
            <p class="mt-1 text-sm text-slate-700">
                Registro histórico inmutable de autenticaciones, cambios administrativos y accesos denegados.
            </p>
        </div>

        <section aria-label="Filtros de bitácora" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 sm:items-end">
                <div>
                    <label for="actor_id" class="block text-sm font-semibold text-slate-900">
                        Actor
                    </label>
                    <select
                        id="actor_id"
                        name="actor_id"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todos los actores</option>
                        @foreach ($actors as $actorOption)
                            <option value="{{ $actorOption->getKey() }}" @selected($filters['actor_id'] === (string) $actorOption->getKey())>
                                {{ $actorOption->name }} ({{ $actorOption->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="action" class="block text-sm font-semibold text-slate-900">
                        Acción
                    </label>
                    <select
                        id="action"
                        name="action"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todas las acciones</option>
                        @foreach ($knownActions as $actionOption)
                            <option value="{{ $actionOption }}" @selected($filters['action'] === $actionOption)>
                                {{ $actionOption }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="entity_type" class="block text-sm font-semibold text-slate-900">
                        Entidad
                    </label>
                    <select
                        id="entity_type"
                        name="entity_type"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todas las entidades</option>
                        @foreach ($entityTypes as $entityKey => $entityLabel)
                            <option value="{{ $entityKey }}" @selected($filters['entity_type'] === $entityKey)>
                                {{ $entityLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="date_from" class="block text-sm font-semibold text-slate-900">
                        Desde (UTC)
                    </label>
                    <input
                        id="date_from"
                        name="date_from"
                        type="date"
                        value="{{ $filters['date_from'] }}"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                </div>

                <div>
                    <label for="date_to" class="block text-sm font-semibold text-slate-900">
                        Hasta (UTC)
                    </label>
                    <input
                        id="date_to"
                        name="date_to"
                        type="date"
                        value="{{ $filters['date_to'] }}"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                </div>

                <div class="flex flex-wrap gap-3 sm:col-span-2 lg:col-span-5">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Filtrar eventos
                    </button>
                    @if ($filters['actor_id'] !== '' || $filters['action'] !== '' || $filters['entity_type'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                        <a href="{{ route('admin.audit.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Limpiar filtros
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($logs->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <h2 class="text-lg font-semibold text-slate-950">No hay eventos registrados</h2>
                <p class="mt-2 text-sm text-slate-700">
                    No se encontraron registros que coincidan con los filtros seleccionados.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Eventos inmutables de auditoría del sistema</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Fecha (UTC)</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Actor</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Acción</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Entidad</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Detalle sanitizado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white align-top">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-800">
                                    {{ $log->occurred_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-900">
                                    <p class="font-medium">{{ $log->actor_name ?? 'Sistema / Anónimo' }}</p>
                                    @if ($log->actor_email)
                                        <p class="text-xs text-slate-700">{{ $log->actor_email }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-slate-950">
                                    {{ $log->action }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-800">
                                    {{ $log->entity_type }}
                                    @if ($log->entity_id)
                                        <span class="block font-mono text-xs text-slate-600">{{ $log->entity_id }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs text-slate-700">
                                    @if ($log->old_values !== null)
                                        <div><span class="font-semibold text-slate-900">Antes:</span> {{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</div>
                                    @endif
                                    @if ($log->new_values !== null)
                                        <div><span class="font-semibold text-slate-900">Después:</span> {{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
