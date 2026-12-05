@extends('layouts.app')

@section('title', 'La sesión expiró | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-xl rounded-xl border border-slate-300 bg-white p-8 shadow-xs">
        <p class="text-sm font-semibold tracking-wide text-slate-700 uppercase">Error 419</p>
        <h1 id="contenido-principal" tabindex="-1" class="mt-2 text-2xl font-bold text-slate-950">La sesión expiró</h1>
        <p class="mt-3 text-base text-slate-700">El formulario tardó demasiado en enviarse y la sesión de seguridad caducó. Vuelve atrás, recarga la página e inténtalo de nuevo; no se guardó ningún cambio.</p>

        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Volver al panel principal
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Iniciar sesión
                </a>
            @endauth
        </div>
    </div>
@endsection
