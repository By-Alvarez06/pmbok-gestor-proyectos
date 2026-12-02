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
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div>
                <p class="text-sm font-semibold tracking-wide text-slate-700 uppercase">
                    Gestor de Proyectos de Software · PMBOK 7.ª Edición
                </p>
            </div>
            <nav aria-label="Navegación principal">
                <ul class="flex items-center gap-4 text-sm font-medium">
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
                </ul>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-8 sm:px-6">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-4xl px-4 py-4 text-sm text-slate-700 sm:px-6">
            <p>Plataforma de gestión de proyectos alineada al PMBOK 7.ª edición · Proyecto académico UTPL</p>
        </div>
    </footer>
</body>
</html>
