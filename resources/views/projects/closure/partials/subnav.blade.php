{{-- Secciones del cierre --}}
<nav aria-label="Secciones del cierre" class="flex flex-wrap gap-2 text-sm">
    @foreach ([
        'projects.closure.show' => 'Condiciones',
        'projects.closure.report.show' => 'Informe final',
        'projects.closure.lessons.show' => 'Lecciones',
    ] as $routeName => $label)
        @if (Route::has($routeName))
            @php($active = request()->routeIs($routeName))
            <a href="{{ route($routeName, $project) }}"
               @if ($active) aria-current="page" @endif
               class="inline-flex min-h-10 items-center rounded-lg border px-3 py-1.5 font-semibold {{ $active ? 'border-blue-900 bg-blue-900 text-white' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-100' }}">
                {{ $label }}
            </a>
        @endif
    @endforeach
</nav>
