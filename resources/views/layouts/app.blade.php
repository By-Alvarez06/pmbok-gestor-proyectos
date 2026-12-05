<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Gestor de Proyectos PMBOK')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <a href="#contenido-principal" class="skip-link">Saltar al contenido principal</a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div>
                <p class="text-sm font-semibold tracking-wide text-slate-700 uppercase">
                    Gestor de Proyectos de Software · PMBOK 7.ª Edición
                </p>
            </div>
            <nav aria-label="Navegación principal">
                <ul class="flex flex-wrap items-center gap-2 text-sm font-medium sm:gap-3">
                    <li>
                        <a href="{{ route('status.home') }}"
                           class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                            Estado del sistema
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('status.health') }}"
                           class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                            Diagnóstico JSON
                        </a>
                    </li>
                    @auth
                        @if (Route::has('dashboard'))
                            <li>
                                <a href="{{ route('dashboard') }}"
                                   class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                    Panel
                                </a>
                            </li>
                        @endif
                        @if (Route::has('projects.index'))
                            <li>
                                <a href="{{ route('projects.index') }}"
                                   class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                    Proyectos
                                </a>
                            </li>
                        @endif
                        @if (Route::has('lessons.library'))
                            <li>
                                <a href="{{ route('lessons.library') }}"
                                   class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                    Lecciones
                                </a>
                            </li>
                        @endif
                        @if (auth()->user()?->isSuperadmin())
                            <li>
                                <a href="{{ route('cmi.portfolio') }}"
                                   class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                    CMI
                                </a>
                            </li>
                            @if (Route::has('admin.users.index'))
                                <li>
                                    <a href="{{ route('admin.users.index') }}"
                                       class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                        Usuarios
                                    </a>
                                </li>
                            @endif
                            @if (Route::has('admin.deliverables.index'))
                                <li>
                                    <a href="{{ route('admin.deliverables.index') }}"
                                       class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                        Entregables PMBOK
                                    </a>
                                </li>
                            @endif
                            @if (Route::has('admin.audit.index'))
                                <li>
                                    <a href="{{ route('admin.audit.index') }}"
                                       class="inline-flex min-h-10 items-center rounded-md px-3 py-2 text-slate-800 hover:bg-slate-100 hover:text-slate-950">
                                        Auditoría
                                    </a>
                                </li>
                            @endif
                        @endif
                        @if (Route::has('logout'))
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex min-h-10 items-center rounded-md border border-slate-300 bg-white px-3 py-2 text-slate-900 hover:bg-slate-100">
                                        Cerrar sesión
                                    </button>
                                </form>
                            </li>
                        @endif
                    @else
                        @if (Route::has('login'))
                            <li>
                                <a href="{{ route('login') }}"
                                   class="inline-flex min-h-10 items-center rounded-md bg-slate-900 px-3 py-2 font-semibold text-white hover:bg-slate-800">
                                    Iniciar sesión
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8 sm:px-6">
        @if (session('status'))
            <div role="status" class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-950">
                {{ session('status') }}
            </div>
        @endif

        <x-error-summary />

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-5xl px-4 py-4 text-sm text-slate-700 sm:px-6">
            <p>Plataforma de gestión de proyectos alineada al PMBOK 7.ª edición · Proyecto académico UTPL</p>
        </div>
    </footer>
</body>
</html>
