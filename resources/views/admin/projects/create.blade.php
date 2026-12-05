@extends('layouts.app')

@section('title', 'Registrar proyecto | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
            Registrar proyecto
        </h1>
        <p class="mt-2 text-sm text-slate-700">
            Da de alta un nuevo proyecto en la fase inicial (<span class="font-semibold">Inicio</span>) y asigna un gerente responsable activo.
        </p>

        @if ($managers->isEmpty())
            <div role="alert" class="mt-6 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950">
                No existen usuarios activos con rol Administrador disponibles para asignar. Crea o activa un gerente en
                <a href="{{ route('admin.users.index') }}" class="font-semibold underline">Gestión de usuarios</a>.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.projects.store') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-900">
                        Código del proyecto <span aria-hidden="true" class="text-rose-700">*</span>
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code') }}"
                        placeholder="Ej. PMBOK-101"
                        autocapitalize="characters"
                        required
                        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                    @error('code')
                        <p id="code-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="manager_id" class="block text-sm font-semibold text-slate-900">
                        Gerente responsable <span aria-hidden="true" class="text-rose-700">*</span>
                    </label>
                    <select
                        id="manager_id"
                        name="manager_id"
                        required
                        @error('manager_id') aria-invalid="true" aria-describedby="manager_id-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                        <option value="">Selecciona un gerente activo</option>
                        @foreach ($managers as $manager)
                            <option value="{{ $manager->getKey() }}" @selected(old('manager_id') === (string) $manager->getKey())>
                                {{ $manager->name }} ({{ $manager->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('manager_id')
                        <p id="manager_id-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-900">
                    Nombre del proyecto <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                    class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >
                @error('name')
                    <p id="name-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="planned_start_date" class="block text-sm font-semibold text-slate-900">
                        Fecha preliminar de inicio
                    </label>
                    <input
                        id="planned_start_date"
                        name="planned_start_date"
                        type="date"
                        value="{{ old('planned_start_date') }}"
                        @error('planned_start_date') aria-invalid="true" aria-describedby="planned_start_date-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                    @error('planned_start_date')
                        <p id="planned_start_date-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="planned_budget" class="block text-sm font-semibold text-slate-900">
                        Presupuesto preliminar (USD)
                    </label>
                    <input
                        id="planned_budget"
                        name="planned_budget"
                        type="number"
                        step="0.01"
                        min="0"
                        value="{{ old('planned_budget') }}"
                        @error('planned_budget') aria-invalid="true" aria-describedby="planned_budget-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                    @error('planned_budget')
                        <p id="planned_budget-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="summary" class="block text-sm font-semibold text-slate-900">
                    Resumen ejecutivo
                </label>
                <textarea
                    id="summary"
                    name="summary"
                    rows="3"
                    @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >{{ old('summary') }}</textarea>
                @error('summary')
                    <p id="summary-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                        class="inline-flex min-h-12 items-center rounded-lg bg-slate-900 px-5 py-2.5 text-base font-semibold text-white hover:bg-slate-800">
                    Guardar proyecto
                </button>
                <a href="{{ route('projects.index') }}"
                   class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection
