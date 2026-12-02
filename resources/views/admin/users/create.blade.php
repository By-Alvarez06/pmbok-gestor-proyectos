@extends('layouts.app')

@section('title', 'Crear usuario | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
            Crear usuario
        </h1>
        <p class="mt-2 text-sm text-slate-700">
            Registra un nuevo usuario y asigna su rol inicial en el sistema.
        </p>

        <form method="POST" action="{{ route('admin.users.store') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-900">
                    Nombre completo <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    autocomplete="name"
                    required
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                @error('name')
                    <p id="name-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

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
                    required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                @error('email')
                    <p id="email-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="role" class="block text-sm font-semibold text-slate-900">
                    Rol asignado <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <select
                    id="role"
                    name="role"
                    required
                    @error('role') aria-invalid="true" aria-describedby="role-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                    <option value="">Selecciona un rol</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" @selected(old('role', 'administrador') === $roleOption->value)>
                            {{ $roleOption->label() }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p id="role-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-900">
                    Contraseña inicial <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                @error('password')
                    <p id="password-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-900">
                    Confirmar contraseña <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                        class="inline-flex min-h-12 items-center rounded-lg bg-slate-900 px-5 py-2.5 text-base font-semibold text-white hover:bg-slate-800">
                    Guardar usuario
                </button>
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection
