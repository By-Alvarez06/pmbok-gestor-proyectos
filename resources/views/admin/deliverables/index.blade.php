@extends('layouts.app')

@section('title', 'Catálogo de entregables PMBOK 7 | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
                    Catálogo de entregables PMBOK 7
                </h1>
                <p class="mt-1 text-sm text-slate-700">
                    Configura los entregables obligatorios y opcionales de cada fase vinculados a los 8 dominios de desempeño.
                </p>
            </div>
            <a href="{{ route('admin.deliverables.create') }}"
               class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Nuevo entregable
            </a>
        </div>

        <section aria-label="Filtros de entregables" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <form method="GET" action="{{ route('admin.deliverables.index') }}" class="grid gap-4 sm:grid-cols-3 sm:items-end">
                <div>
                    <label for="phase" class="block text-sm font-semibold text-slate-900">
                        Fase
                    </label>
                    <select
                        id="phase"
                        name="phase"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todas las fases</option>
                        @foreach ($phases as $phaseOption)
                            <option value="{{ $phaseOption->value }}" @selected($filters['phase'] === $phaseOption->value)>
                                {{ $phaseOption->order() }}. {{ $phaseOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="required" class="block text-sm font-semibold text-slate-900">
                        Carácter
                    </label>
                    <select
                        id="required"
                        name="required"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-500 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todos</option>
                        <option value="yes" @selected($filters['required'] === 'yes')>Obligatorios</option>
                        <option value="no" @selected($filters['required'] === 'no')>Opcionales</option>
                    </select>
                </div>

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
                        <option value="active" @selected($filters['status'] === 'active')>Activos</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Inactivos</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-3 sm:col-span-3">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Aplicar filtros
                    </button>
                    @if ($filters['phase'] !== '' || $filters['required'] !== '' || $filters['status'] !== '')
                        <a href="{{ route('admin.deliverables.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Limpiar filtros
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($templates->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <h2 class="text-lg font-semibold text-slate-950">No hay entregables registrados</h2>
                <p class="mt-2 text-sm text-slate-700">
                    Ajusta los filtros o crea una nueva plantilla de entregable por fase PMBOK 7.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Catálogo de entregables configurados por fase del ciclo de vida PMBOK 7</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Fase / Orden</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Entregable</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Dominios PMBOK 7</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Requisito</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white align-top">
                        @foreach ($templates as $template)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3.5 text-slate-900">
                                    <span class="font-semibold">{{ $template->phase->order() }}. {{ $template->phase->label() }}</span>
                                    <span class="block text-xs text-slate-600">Orden #{{ $template->sort_order }} · {{ $template->code }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-slate-950">{{ $template->name }}</p>
                                    @if ($template->description)
                                        <p class="mt-1 text-xs text-slate-700">{{ $template->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($template->performanceDomainEnums() as $domain)
                                            <span class="inline-flex rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-950">
                                                {{ $domain->label() }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($template->is_required)
                                        <span class="inline-flex rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-950">
                                            Obligatorio
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                                            Opcional
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($template->is_active)
                                        <span class="inline-flex rounded-full border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                            Activo
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                                            Inactivo
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.deliverables.edit', $template) }}"
                                           class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                                            Editar
                                        </a>
                                        <form method="POST" action="{{ route('admin.deliverables.toggle-status', $template) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                data-confirm-dialog="confirm-deliverable-status-dialog"
                                                data-confirm-text="{{ $template->is_active ? '¿Deseas desactivar el entregable «'.$template->name.'»? Dejará de exigirse en fases abiertas.' : '¿Deseas activar el entregable «'.$template->name.'»?' }}"
                                                data-confirm-action-label="{{ $template->is_active ? 'Sí, desactivar' : 'Sí, activar' }}"
                                                class="inline-flex min-h-10 items-center rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $template->is_active ? 'border-rose-300 bg-rose-50 text-rose-900 hover:bg-rose-100' : 'border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100' }}"
                                            >
                                                {{ $template->is_active ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                {{ $templates->links() }}
            </div>
        @endif
    </div>

    <dialog
        id="confirm-deliverable-status-dialog"
        aria-labelledby="confirm-deliverable-title"
        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl"
    >
        <h2 id="confirm-deliverable-title" class="text-lg font-bold text-slate-950">
            Confirmar cambio en catálogo
        </h2>
        <p data-confirm-message class="mt-2 text-sm text-slate-700">
            ¿Deseas modificar el estado de este entregable en el catálogo?
        </p>

        <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-3">
            <button
                type="submit"
                value="cancel"
                autofocus
                class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100"
            >
                Cancelar
            </button>
            <button
                type="submit"
                value="confirm"
                data-confirm-accept
                class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
            >
                Confirmar
            </button>
        </form>
    </dialog>
@endsection
