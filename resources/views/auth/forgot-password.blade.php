@extends('layouts.app')

@section('title', 'Recuperar contraseña | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
            Recuperar contraseña
        </h1>
        <p class="mt-2 text-sm text-slate-700">
            Ingresa tu correo electrónico registrado para recibir un enlace temporal de restablecimiento válido durante 60 minutos.
        </p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-900">
                    Correo electrónico <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="done"
                    required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                @error('email')
                    <p id="email-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <button type="submit"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-slate-900 px-4 py-3 text-base font-semibold text-white hover:bg-slate-800">
                Enviar enlace de recuperación
            </button>
        </form>

        <div class="mt-5 border-t border-slate-200 pt-4 text-sm">
            <a href="{{ route('login') }}" class="font-medium text-blue-800 underline hover:text-blue-950">
                Volver a iniciar sesión
            </a>
        </div>
    </div>
@endsection
