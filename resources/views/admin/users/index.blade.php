@extends('layouts.app')

@section('title', 'Gestión de usuarios | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
                    Gestión de usuarios
                </h1>
                <p class="mt-1 text-sm text-slate-700">
                    Administra cuentas, roles y estado de acceso de la plataforma.
                </p>
            </div>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800">
                Crear usuario
            </a>
        </div>

        @error('user')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                {{ $message }}
            </div>
        @enderror

        <section aria-label="Filtros de usuarios" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-4 sm:grid-cols-4 sm:items-end">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-sm font-semibold text-slate-900">
                        Buscar por nombre o correo
                    </label>
                    <input
                        id="search"
                        name="search"
                        type="search"
                        value="{{ $filters['search'] }}"
                        placeholder="Ej. María o maria@pmbok.local"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2 text-sm text-slate-950"
                    >
                </div>

                <div>
                    <label for="role" class="block text-sm font-semibold text-slate-900">
                        Rol
                    </label>
                    <select
                        id="role"
                        name="role"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}" @selected($filters['role'] === $roleOption->value)>
                                {{ $roleOption->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-slate-900">
                        Estado
                    </label>
                    <select
                        id="status"
                        name="status"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border border-slate-400 bg-white px-3 py-2 text-sm text-slate-950"
                    >
                        <option value="">Todos</option>
                        <option value="active" @selected($filters['status'] === 'active')>Activos</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Inactivos</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-3 sm:col-span-4">
                    <button type="submit"
                            class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Aplicar filtros
                    </button>
                    @if ($filters['search'] !== '' || $filters['role'] !== '' || $filters['status'] !== '')
                        <a href="{{ route('admin.users.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Limpiar filtros
                        </a>
                    @endif
                </div>
            </form>
        </section>

        @if ($users->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                <h2 class="text-lg font-semibold text-slate-950">No se encontraron usuarios</h2>
                <p class="mt-2 text-sm text-slate-700">
                    Ajusta los filtros de búsqueda o registra un nuevo usuario en la plataforma.
                </p>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <caption class="sr-only">Listado de usuarios registrados en el sistema</caption>
                    <thead class="bg-slate-100 text-slate-900">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Nombre</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Correo electrónico</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Rol</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Estado</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @foreach ($users as $managedUser)
                            <tr>
                                <td class="px-4 py-3.5 font-medium text-slate-950">
                                    {{ $managedUser->name }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">
                                    {{ $managedUser->email }}
                                </td>
                                <td class="px-4 py-3.5 text-slate-900">
                                    {{ $managedUser->role->label() }}
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($managedUser->isActive())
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
                                        <a href="{{ route('admin.users.edit', $managedUser) }}"
                                           class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-slate-100">
                                            Editar
                                        </a>
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $managedUser) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                data-confirm-dialog="confirm-user-status-dialog"
                                                data-confirm-text="{{ $managedUser->isActive() ? '¿Deseas desactivar la cuenta de '.$managedUser->name.'? No podrá iniciar sesión hasta volver a activarla.' : '¿Deseas activar nuevamente la cuenta de '.$managedUser->name.'?' }}"
                                                data-confirm-action-label="{{ $managedUser->isActive() ? 'Sí, desactivar' : 'Sí, activar' }}"
                                                class="inline-flex min-h-10 items-center rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $managedUser->isActive() ? 'border-rose-300 bg-rose-50 text-rose-900 hover:bg-rose-100' : 'border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100' }}"
                                            >
                                                {{ $managedUser->isActive() ? 'Desactivar' : 'Activar' }}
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
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <dialog
        id="confirm-user-status-dialog"
        aria-labelledby="confirm-status-title"
        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl"
    >
        <h2 id="confirm-status-title" class="text-lg font-bold text-slate-950">
            Confirmar cambio de estado
        </h2>
        <p data-confirm-message class="mt-2 text-sm text-slate-700">
            ¿Deseas continuar con el cambio de estado de este usuario?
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
