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

        @if ($user->isSuperadmin())
            <section aria-labelledby="actas-pendientes" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 id="actas-pendientes" class="text-lg font-semibold text-slate-950">Actas pendientes de aprobación: {{ $pendingCharters->count() }}</h2>
                @if ($pendingCharters->isEmpty())
                    <p class="mt-2 text-sm text-slate-700">No hay actas de constitución esperando la decisión del sponsor.</p>
                @else
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($pendingCharters as $pendingCharter)
                            @php($charterProject = $charterProjects->get((string) $pendingCharter->project_id))
                            @if ($charterProject)
                                <li>
                                    <a href="{{ route('projects.charter.show', $charterProject) }}" class="font-semibold text-blue-900 underline underline-offset-2 hover:text-blue-700">
                                        {{ $charterProject->code }} · {{ $charterProject->name }}
                                    </a>
                                    <span class="text-slate-700">· lista desde {{ $pendingCharter->updated_at?->format('Y-m-d') }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            @if (Route::has('projects.index'))
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Proyectos</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        {{ $user->isSuperadmin()
                            ? 'Consulta el portafolio completo por fase, gerente y estado.'
                            : 'Consulta y gestiona los entregables y pasos de fase de tus proyectos asignados.' }}
                    </p>
                    @if ($user->isSuperadmin())
                        <p class="mt-2 text-xs font-semibold text-blue-900">
                            Solicitudes de paso pendientes: {{ $pendingTransitionsCount }}
                        </p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('projects.index') }}"
                           class="inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                            Ir a proyectos
                        </a>
                        @if ($user->isSuperadmin() && Route::has('admin.projects.create'))
                            <a href="{{ route('admin.projects.create') }}"
                               class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                                Registrar proyecto
                            </a>
                        @endif
                    </div>
                </article>
            @endif

            @if ($user->isSuperadmin())
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Cuadro de mando del portafolio</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        Distribución por fase y gerente, y proyectos con alertas de salud.
                    </p>
                    <a href="{{ route('cmi.portfolio') }}"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Ver cuadro de mando
                    </a>
                </article>
            @endif

            @if ($user->isSuperadmin() && Route::has('admin.deliverables.index'))
                <article class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="text-lg font-semibold text-slate-950">Entregables PMBOK</h2>
                    <p class="mt-2 text-sm text-slate-700">
                        Configura entregables obligatorios y dominios de desempeño por cada fase del ciclo de vida.
                    </p>
                    <a href="{{ route('admin.deliverables.index') }}"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Configurar catálogo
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
