@extends('layouts.app')

@section('title', $project->name.' | Gestor PMBOK')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">
                    {{ $project->code }}
                </p>
                <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">
                    {{ $project->name }}
                </h1>
            </div>
            @if (! $canManage)
                <span class="inline-flex rounded-full border border-slate-300 bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-800">
                    Solo lectura
                </span>
            @endif
        </div>

        <section aria-label="Información del proyecto" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
            <dl class="grid gap-4 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="font-semibold text-slate-700">Gerente asignado</dt>
                    <dd class="mt-1 text-slate-950">{{ $project->manager->name ?? 'Sin asignar' }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-700">Estado</dt>
                    <dd class="mt-1 capitalize text-slate-950">{{ $project->status }}</dd>
                </div>
            </dl>

            <div class="border-t border-slate-200 pt-4">
                <h2 class="text-base font-semibold text-slate-950">Resumen operativo</h2>
                @if ($canManage)
                    <form method="POST" action="{{ route('projects.update', $project) }}" class="mt-3 space-y-4" novalidate>
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="summary" class="block text-sm font-semibold text-slate-900">
                                Descripción ejecutiva del proyecto
                            </label>
                            <textarea
                                id="summary"
                                name="summary"
                                rows="4"
                                @error('summary') aria-invalid="true" aria-describedby="summary-error" @enderror
                                class="mt-1.5 block w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                            >{{ old('summary', $project->summary) }}</textarea>
                            @error('summary')
                                <p id="summary-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit"
                                    class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Guardar resumen
                            </button>
                            <a href="{{ route('projects.index') }}"
                               class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                                Volver al listado
                            </a>
                        </div>
                    </form>
                @else
                    <p class="mt-2 text-sm leading-6 text-slate-800">
                        {{ $project->summary ?: 'Sin resumen operativo registrado.' }}
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('projects.index') }}"
                           class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Volver al listado
                        </a>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
