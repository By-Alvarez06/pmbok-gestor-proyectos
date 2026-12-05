@extends('layouts.app')

@section('title', 'Lecciones aprendidas · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $domainLabels = collect($domains)->mapWithKeys(fn ($domain) => [$domain->value => $domain->label()])->all();
    $categoryLabels = collect($categories)->mapWithKeys(fn ($category) => [$category->value => $category->label()])->all();
    $currentCategory = old('category', $editing?->category->value);
    $currentDomain = old('domain', $editing?->domain);
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Lecciones aprendidas</h1>
            <p class="mt-2 text-sm text-slate-700">Registra lo aprendido a medida que surge; el cierre del proyecto las reutiliza.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @error('control')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: las lecciones quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">Las lecciones están en solo lectura (solo el gerente asignado las modifica, con el proyecto activo y en Ejecución, Seguimiento y control o Cierre).</p>
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Lecciones registradas ({{ count($lessons) }}@if ($filter) de {{ $total }}@endif)</h2>

            <form method="GET" action="{{ route('projects.control.lessons.index', $project) }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="categoria" class="block text-sm font-semibold text-slate-900">Filtrar por categoría</label>
                    <select id="categoria" name="categoria" class="{{ $control }}">
                        <option value="">Todas</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected($filter === $category->value)>{{ $category->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Filtrar</button>
            </form>

            @if ($lessons === [])
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-sm text-slate-700">{{ $filter ? 'No hay lecciones en esta categoría.' : 'Aún no hay lecciones registradas.' }}</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Lecciones aprendidas del proyecto</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Lección</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Categoría</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Dominio</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Autor y fecha</th>
                                @if ($canEdit)<th scope="col" class="px-4 py-3 font-semibold">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($lessons as $lesson)
                                <tr>
                                    <th scope="row" class="px-4 py-3 text-slate-950">
                                        <span class="font-semibold">{{ $lesson->title }}</span>
                                        <span class="mt-1 block font-normal text-slate-800">{{ $lesson->description }}</span>
                                    </th>
                                    <td class="px-4 py-3 text-slate-800">{{ $lesson->category->label() }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $domainLabels[$lesson->domain] ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $lesson->created_by_name }} · {{ $lesson->created_at?->format('Y-m-d') }}</td>
                                    @if ($canEdit)
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-2">
                                                <a href="{{ route('projects.control.lessons.index', [$project, 'editar' => $lesson->getKey()]) }}#formulario-leccion" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">Editar<span class="sr-only"> «{{ $lesson->title }}»</span></a>
                                                <form method="POST" action="{{ route('projects.control.lessons.destroy', [$project, $lesson]) }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                            data-confirm-dialog="confirm-lesson-dialog"
                                                            data-confirm-text="Se eliminará la lección «{{ $lesson->title }}». La acción queda en la bitácora."
                                                            data-confirm-action-label="Eliminar"
                                                            class="inline-flex min-h-11 items-center rounded-lg border border-rose-300 px-3 py-1.5 text-sm font-semibold text-rose-900 hover:bg-rose-50">Eliminar<span class="sr-only"> «{{ $lesson->title }}»</span></button>
                                                </form>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($canEdit)
            <x-confirm-dialog id="confirm-lesson-dialog" title="Eliminar lección" />

            <section id="formulario-leccion" aria-labelledby="form-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="form-titulo" class="text-lg font-semibold text-slate-950">{{ $editing ? 'Editar lección' : 'Nueva lección' }}</h2>
                <form method="POST" action="{{ $editing ? route('projects.control.lessons.update', [$project, $editing]) : route('projects.control.lessons.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-2" novalidate>
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <div class="md:col-span-2"><x-form-field name="title" label="Título" :required="true" :value="$editing?->title" /></div>
                    <div class="md:col-span-2"><x-form-field name="description" label="Descripción" type="textarea" :required="true" :value="$editing?->description" /></div>
                    <div>
                        <label for="category" class="block text-sm font-semibold text-slate-900">Categoría <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                        <select id="category" name="category" class="{{ $control }}" @error('category') aria-invalid="true" aria-describedby="category-error" @enderror>
                            <option value="">Selecciona…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected($currentCategory === $category->value)>{{ $category->label() }}</option>
                            @endforeach
                        </select>
                        @error('category')<p id="category-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="domain" class="block text-sm font-semibold text-slate-900">Dominio de desempeño</label>
                        <select id="domain" name="domain" class="{{ $control }}" @error('domain') aria-invalid="true" aria-describedby="domain-error" @enderror>
                            <option value="">Sin dominio</option>
                            @foreach ($domains as $domain)
                                <option value="{{ $domain->value }}" @selected($currentDomain === $domain->value)>{{ $domain->label() }}</option>
                            @endforeach
                        </select>
                        @error('domain')<p id="domain-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex flex-wrap items-end gap-3 md:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">{{ $editing ? 'Guardar cambios' : 'Registrar lección' }}</button>
                        @if ($editing)<a href="{{ route('projects.control.lessons.index', $project) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Cancelar edición</a>@endif
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
