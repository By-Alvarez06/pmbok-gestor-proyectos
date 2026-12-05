@extends('layouts.app')

@section('title', 'Solicitudes de cambio · '.$project->name.' | Gestor PMBOK')

@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $statusClass = [
        'borrador' => 'border-slate-300 bg-slate-100 text-slate-900',
        'pendiente' => 'border-amber-400 bg-amber-50 text-amber-950',
        'aprobada' => 'border-emerald-400 bg-emerald-50 text-emerald-900',
        'rechazada' => 'border-rose-400 bg-rose-50 text-rose-900',
    ];
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Solicitudes de cambio</h1>
            <p class="mt-2 text-sm text-slate-700">Toda modificación al alcance, cronograma o costo pasa por una solicitud que decide el Superadmin; al aprobarse se crea una nueva versión de la línea base.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @error('control')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: las solicitudes quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">Las solicitudes están en solo lectura (solo el gerente asignado las crea, con el proyecto activo y en Seguimiento y control).</p>
        @endif

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Solicitudes registradas ({{ count($requests) }})</h2>

            @if ($requests === [])
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-sm text-slate-700">Aún no hay solicitudes de cambio.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Solicitudes de cambio del proyecto</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Título</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Tipo</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Estado</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Cambios</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($requests as $item)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-semibold text-slate-950">
                                        <a href="{{ route('projects.control.changes.show', [$project, $item]) }}" class="text-blue-900 underline underline-offset-2">{{ $item->title }}</a>
                                    </th>
                                    <td class="px-4 py-3 text-slate-800">{{ $item->type->label() }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusClass[$item->status->value] }}">{{ $item->status->label() }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ count($item->changes) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($canEdit)
            <section aria-labelledby="nueva-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="nueva-titulo" class="text-lg font-semibold text-slate-950">Nueva solicitud</h2>
                <form method="POST" action="{{ route('projects.control.changes.store', $project) }}" class="mt-4 grid gap-4 md:grid-cols-2" novalidate>
                    @csrf
                    <div>
                        <label for="type" class="block text-sm font-semibold text-slate-900">Tipo de cambio <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                        <select id="type" name="type" class="{{ $control }}" @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                            <option value="">Selecciona…</option>
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('type')<p id="type-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </div>
                    <x-form-field name="title" label="Título" :required="true" />
                    <div class="md:col-span-2"><x-form-field name="description" label="Descripción del cambio" type="textarea" :required="true" /></div>
                    <div class="md:col-span-2"><x-form-field name="justification" label="Justificación" type="textarea" :required="true" /></div>
                    <x-form-field name="impact_scope" label="Impacto en el alcance" type="textarea" hint="Obligatorio para enviar la solicitud." />
                    <x-form-field name="impact_schedule" label="Impacto en el cronograma" type="textarea" hint="Obligatorio para enviar la solicitud." />
                    <x-form-field name="impact_cost" label="Impacto en el costo" type="textarea" hint="Obligatorio para enviar la solicitud." />
                    <div class="flex items-end md:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Crear solicitud</button>
                    </div>
                </form>
            </section>
        @endif
    </div>
@endsection
