@extends('layouts.app')

@section('title', 'Biblioteca de lecciones | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $domainLabels = collect($domains)->mapWithKeys(fn ($domain) => [$domain->value => $domain->label()])->all();
    $filtered = $filters['categoria'] !== '' || $filters['dominio'] !== '' || $filters['q'] !== '';
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">Biblioteca de lecciones</h1>
            <p class="mt-2 text-sm text-slate-700">
                Lecciones aprendidas de proyectos ya cerrados del portafolio.
                {{ $isSuperadmin ? 'Como Superadmin ves todas, compartidas o no.' : 'Aquí aparecen las que los gerentes marcaron como compartidas.' }}
            </p>
        </div>

        <form method="GET" action="{{ route('lessons.library') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:grid-cols-4" role="search" aria-label="Filtrar lecciones">
            <div>
                <label for="q" class="block text-sm font-semibold text-slate-900">Buscar en título y descripción</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] }}" class="{{ $control }}">
            </div>
            <div>
                <label for="categoria" class="block text-sm font-semibold text-slate-900">Categoría</label>
                <select id="categoria" name="categoria" class="{{ $control }}">
                    <option value="">Todas</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->value }}" @selected($filters['categoria'] === $category->value)>{{ $category->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dominio" class="block text-sm font-semibold text-slate-900">Dominio de desempeño</label>
                <select id="dominio" name="dominio" class="{{ $control }}">
                    <option value="">Todos</option>
                    @foreach ($domains as $domain)
                        <option value="{{ $domain->value }}" @selected($filters['dominio'] === $domain->value)>{{ $domain->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Filtrar</button>
                @if ($filtered)
                    <a href="{{ route('lessons.library') }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Limpiar filtros</a>
                @endif
            </div>
        </form>

        <section aria-labelledby="resultados-titulo" class="space-y-3">
            <h2 id="resultados-titulo" class="text-lg font-semibold text-slate-950">{{ count($lessons) }} {{ count($lessons) === 1 ? 'lección' : 'lecciones' }}</h2>
            @if ($lessons === [])
                <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                    {{ $filtered ? 'No hay lecciones que coincidan con los filtros.' : 'Aún no hay lecciones disponibles: aparecerán cuando se cierren proyectos con lecciones compartidas.' }}
                </p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Lecciones aprendidas de proyectos cerrados</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Lección</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Categoría</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Dominio</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Proyecto de origen</th>
                                @if ($isSuperadmin)<th scope="col" class="px-4 py-3 font-semibold">Visibilidad</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($lessons as $lesson)
                                <tr>
                                    <th scope="row" class="px-4 py-3 text-slate-950">
                                        <span class="font-semibold">{{ $lesson['title'] }}</span>
                                        <span class="mt-1 block font-normal text-slate-800">{{ $lesson['description'] }}</span>
                                    </th>
                                    <td class="px-4 py-3 text-slate-800">{{ $lesson['category']->label() }}</td>
                                    <td class="px-4 py-3 text-slate-800">{{ $domainLabels[$lesson['domain']] ?? '—' }}</td>
                                    <td class="px-4 py-3 text-slate-800">
                                        <span class="font-semibold">{{ $lesson['project_name'] }}</span>
                                        <span class="block font-mono text-xs">{{ $lesson['project_code'] }}@if ($lesson['closed_at']) · cerrado el {{ $lesson['closed_at'] }}@endif</span>
                                        @if ($lesson['author'])<span class="block text-xs">Autor: {{ $lesson['author'] }}</span>@endif
                                    </td>
                                    @if ($isSuperadmin)<td class="px-4 py-3 text-slate-800">{{ $lesson['shared'] ? 'Compartida' : 'Privada del proyecto' }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
