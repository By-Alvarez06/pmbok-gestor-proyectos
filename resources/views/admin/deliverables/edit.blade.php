@extends('layouts.app')

@section('title', 'Editar entregable PMBOK 7 | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-2xl rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">
            Editar entregable: {{ $template->name }}
        </h1>
        <p class="mt-2 text-sm text-slate-700">
            Los cambios aplican a fases abiertas; las fases ya aprobadas conservan su instantánea histórica.
        </p>

        <form method="POST" action="{{ route('admin.deliverables.update', $template) }}" class="mt-6 space-y-5" novalidate>
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-900">
                        Código interno <span aria-hidden="true" class="text-rose-700">*</span>
                    </label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code', $template->code) }}"
                        autocapitalize="none"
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
                    <label for="phase" class="block text-sm font-semibold text-slate-900">
                        Fase del ciclo de vida <span aria-hidden="true" class="text-rose-700">*</span>
                    </label>
                    <select
                        id="phase"
                        name="phase"
                        required
                        @error('phase') aria-invalid="true" aria-describedby="phase-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                        @foreach ($phases as $phaseOption)
                            <option value="{{ $phaseOption->value }}" @selected(old('phase', $template->phase->value) === $phaseOption->value)>
                                {{ $phaseOption->order() }}. {{ $phaseOption->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('phase')
                        <p id="phase-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-semibold text-slate-900">
                    Nombre del entregable <span aria-hidden="true" class="text-rose-700">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $template->name) }}"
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

            <div>
                <label for="description" class="block text-sm font-semibold text-slate-900">
                    Descripción guía
                </label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
                    class="mt-1.5 block w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                >{{ old('description', $template->description) }}</textarea>
                @error('description')
                    <p id="description-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <fieldset class="rounded-lg border border-slate-300 p-4">
                <legend class="px-1 text-sm font-semibold text-slate-900">
                    Dominios de desempeño PMBOK 7 <span aria-hidden="true" class="text-rose-700">*</span>
                </legend>
                @php($selectedDomains = is_array(old('performance_domains')) ? old('performance_domains') : ($template->getAttribute('performance_domains') ?? []))
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach ($domains as $domainOption)
                        <label for="domain_{{ $domainOption->value }}" class="flex min-h-10 items-center gap-2.5 rounded-md px-2 py-1.5 text-sm text-slate-900 hover:bg-slate-50">
                            <input
                                id="domain_{{ $domainOption->value }}"
                                name="performance_domains[]"
                                type="checkbox"
                                value="{{ $domainOption->value }}"
                                @checked(in_array($domainOption->value, $selectedDomains, true))
                                class="h-4 w-4 rounded border-slate-500"
                            >
                            <span>{{ $domainOption->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('performance_domains')
                    <p role="alert" class="mt-2 text-sm font-medium text-rose-700">
                        {{ $message }}
                    </p>
                @enderror
            </fieldset>

            <div class="grid gap-5 sm:grid-cols-2 sm:items-center">
                <div>
                    <label for="sort_order" class="block text-sm font-semibold text-slate-900">
                        Orden dentro de la fase <span aria-hidden="true" class="text-rose-700">*</span>
                    </label>
                    <input
                        id="sort_order"
                        name="sort_order"
                        type="number"
                        min="1"
                        max="999"
                        value="{{ old('sort_order', $template->sort_order) }}"
                        required
                        @error('sort_order') aria-invalid="true" aria-describedby="sort_order-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950"
                    >
                    @error('sort_order')
                        <p id="sort_order-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="pt-5">
                    <label for="is_required" class="flex min-h-11 items-center gap-2.5 text-sm font-semibold text-slate-900">
                        <input
                            id="is_required"
                            name="is_required"
                            type="checkbox"
                            value="1"
                            @checked((bool) old('is_required', $template->is_required))
                            class="h-4 w-4 rounded border-slate-500"
                        >
                        <span>Obligatorio para aprobar el paso de fase</span>
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                        class="inline-flex min-h-12 items-center rounded-lg bg-slate-900 px-5 py-2.5 text-base font-semibold text-white hover:bg-slate-800">
                    Actualizar entregable
                </button>
                <a href="{{ route('admin.deliverables.index') }}"
                   class="inline-flex min-h-12 items-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-base font-semibold text-slate-900 hover:bg-slate-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection
