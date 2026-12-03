@extends('layouts.app')

@section('title', 'Panel principal | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <p class="text-sm font-semibold text-slate-700">{{ $user->role->label() }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950 sm:text-3xl">
                Bienvenido, {{ $user->name }}
            </h1>
            <p class="mt-2 text-base text-slate-700">
                {{ $user->isSuperadmin()
                    ? 'Desde aquí puedes administrar usuarios de la PMO, consultar la bitácora de auditoría y revisar los proyectos en modo lectura.'
                    : 'Desde aquí puedes consultar y gestionar únicamente los proyectos de software que tienes asignados.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @if (Route::has('projects.index'))
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Proyectos</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        {{ $user->isSuperadmin()
                            ? 'Consulta el listado de proyectos del portafolio en modo lectura.'
                            : 'Consulta y actualiza tus proyectos asignados con aislamiento estricto.' }}
                    </p>
                    <a href="{{ route('projects.index') }}"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Ir a proyectos
                    </a>
                </article>
            @endif

            @if ($user->isSuperadmin() && Route::has('admin.users.index'))
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Gestión de usuarios</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        Crea cuentas de gerentes, asigna roles y desactiva o reactiva accesos.
                    </p>
                    <a href="{{ route('admin.users.index') }}"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Administrar usuarios
                    </a>
                </article>
            @endif

            @if ($user->isSuperadmin() && Route::has('admin.audit.index'))
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Bitácora de auditoría</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        Consulta y filtra los eventos históricos inmutables del sistema.
                    </p>
                    <a href="{{ route('admin.audit.index') }}"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Ver auditoría
                    </a>
                </article>
            @endif
        </div>
    </div>
@endsection
