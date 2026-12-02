@extends('layouts.app')

@section('title', 'Acceso denegado | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-xl rounded-xl border border-rose-300 bg-white p-8 shadow-xs">
        <p class="text-sm font-semibold tracking-wide text-rose-800 uppercase">Error 403</p>
        <h1 id="contenido-principal" tabindex="-1" class="mt-2 text-2xl font-bold text-slate-950">
            Acceso denegado
        </h1>
        <p class="mt-3 text-base text-slate-700">
            No cuentas con permisos para consultar o modificar este recurso. El intento ha quedado registrado en la bitácora de auditoría.
        </p>

        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                @if (Route::has('dashboard'))
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Volver al panel principal
                    </a>
                @endif
            @else
                @if (Route::has('login'))
                    <a href="{{ route('login') }}"
                       class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Iniciar sesión
                    </a>
                @endif
            @endauth
        </div>
    </div>
@endsection
