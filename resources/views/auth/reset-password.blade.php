@extends('layouts.app')

@section('title', 'Restablecer contraseña | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
            Restablecer contraseña
        </h1>
        <p class="mt-2 text-sm text-slate-700">
            Define una nueva contraseña de al menos 8 caracteres para tu cuenta.
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-900">
                    Correo electrónico <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $email) }}"
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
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

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-900">
                    Nueva contraseña <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    enterkeyhint="next"
                    required
                    aria-describedby="password-help @error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                <p id="password-help" class="mt-1 text-xs text-slate-700">Mínimo 8 caracteres.</p>
                @error('password')
                    <p id="password-error" role="alert" class="mt-1 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-900">
                    Confirmar nueva contraseña <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    enterkeyhint="done"
                    required
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
            </div>

            <button type="submit"
                    class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-slate-900 px-4 py-3 text-base font-semibold text-white hover:bg-slate-800">
                Restablecer contraseña
            </button>
        </form>
    </div>
@endsection
