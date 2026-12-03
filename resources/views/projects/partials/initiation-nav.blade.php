{{-- Navegación entre las secciones de la fase de Inicio del proyecto --}}
<nav aria-label="Secciones del proyecto" class="flex flex-wrap gap-2 text-sm">
    @foreach ([
        'projects.show' => 'Resumen y fases',
        'projects.cmi.show' => 'Cuadro de mando',
        'projects.charter.show' => 'Acta de constitución',
        'projects.stakeholders.index' => 'Interesados ('.$project->stakeholders()->count().')',
    ] as $routeName => $label)
        @if (Route::has($routeName))
            <a href="{{ route($routeName, $project) }}"
               @if (request()->routeIs($routeName)) aria-current="page" @endif
               class="inline-flex min-h-10 items-center rounded-lg border px-3 py-1.5 font-semibold {{ request()->routeIs($routeName) ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-100' }}">
                {{ $label }}
            </a>
        @endif
    @endforeach
</nav>
