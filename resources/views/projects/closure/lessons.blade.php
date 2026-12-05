@extends('layouts.app')

@section('title', 'Consolidación de lecciones · '.$project->name.' | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">Consolidación de lecciones aprendidas</h1>
            <p class="mt-2 text-sm text-slate-700">Revisa las lecciones del proyecto, marca las que se comparten con el portafolio y confirma la consolidación.</p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.closure.partials.subnav', ['project' => $project])

        @if (session('status'))
            <p role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-950">{{ session('status') }}</p>
        @endif

        @error('closure')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($project->isArchived())
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">El proyecto está archivado: las lecciones consolidadas quedaron en solo lectura.</p>
        @elseif ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de cierre pendiente de la PMO: las lecciones quedan en solo lectura hasta que se resuelva.</p>
        @elseif (! $canEdit)
            <p role="status" class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">La consolidación está en solo lectura (solo el gerente asignado la modifica, con el proyecto activo y en la fase Cierre).</p>
        @endif

        <section aria-labelledby="estado-titulo" class="space-y-2">
            <h2 id="estado-titulo" class="text-lg font-semibold text-slate-950">Estado de la consolidación</h2>
            @if ($consolidation && $isValid)
                <p role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
                    Consolidación confirmada por {{ $consolidation->confirmed_by_name }} el {{ \Illuminate\Support\Carbon::parse($consolidation->confirmed_at)->setTimezone(config('app.timezone'))->format('Y-m-d H:i') }}
                    con {{ $consolidation->lessons_count }} lecciones.
                </p>
                <p class="text-sm text-slate-900"><span class="font-semibold">Resumen general:</span> {{ $consolidation->summary }}</p>
            @elseif ($consolidation)
                <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    La consolidación quedó desactualizada: una lección cambió después de confirmarla. Vuelve a confirmarla.
                </p>
                <p class="text-sm text-slate-900"><span class="font-semibold">Último resumen:</span> {{ $consolidation->summary }}</p>
            @else
                <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">La consolidación aún no está confirmada.</p>
            @endif
        </section>

        <section aria-labelledby="lista-titulo" class="space-y-3">
            <h2 id="lista-titulo" class="text-lg font-semibold text-slate-950">Lecciones del proyecto ({{ count($lessons) }})</h2>
            @if ($lessons === [])
                <p class="rounded-lg border border-slate-300 bg-slate-100 px-4 py-3 text-sm text-slate-900">
                    Aún no hay lecciones registradas. @if ($canMaintain) <a href="{{ route('projects.control.lessons.index', $project) }}" class="font-semibold underline">Registra la primera</a>. @endif
                </p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Lecciones aprendidas del proyecto y si se comparten con el portafolio</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Lección</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Categoría</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Autor</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Portafolio</th>
                                @if ($canEdit || $canMaintain)<th scope="col" class="px-4 py-3 font-semibold">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($lessons as $lesson)
                                <tr>
                                    <th scope="row" class="px-4 py-3 align-top font-semibold text-slate-950">
                                        {{ $lesson->title }}
                                        <span class="mt-1 block text-sm font-normal text-slate-800">{{ $lesson->description }}</span>
                                    </th>
                                    <td class="px-4 py-3 align-top">{{ $lesson->category->label() }}</td>
                                    <td class="px-4 py-3 align-top">{{ $lesson->created_by_name }}</td>
                                    <td class="px-4 py-3 align-top font-semibold">{{ $lesson->shared ? 'Compartida con el portafolio' : 'No compartida' }}</td>
                                    @if ($canEdit || $canMaintain)
                                        <td class="px-4 py-3 align-top">
                                            <div class="flex flex-wrap gap-2">
                                                @if ($canEdit)
                                                    <form method="POST" action="{{ route('projects.closure.lessons.share', [$project, $lesson]) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="shared" value="{{ $lesson->shared ? '0' : '1' }}">
                                                        <button type="submit" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                                                            {{ $lesson->shared ? 'Dejar de compartir' : 'Compartir con el portafolio' }}<span class="sr-only">: {{ $lesson->title }}</span>
                                                        </button>
                                                    </form>
                                                @endif
                                                @if ($canMaintain)
                                                    <a href="{{ route('projects.control.lessons.index', [$project, 'editar' => (string) $lesson->getKey()]) }}#formulario-leccion" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">Editar<span class="sr-only">: {{ $lesson->title }}</span></a>
                                                @endif
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($canMaintain)
                <p class="text-sm text-slate-700"><a href="{{ route('projects.control.lessons.index', $project) }}" class="font-semibold underline">Registrar, editar o borrar lecciones</a></p>
            @endif
        </section>

        @if ($canEdit)
            <section aria-labelledby="confirmar-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="confirmar-titulo" class="text-lg font-semibold text-slate-950">Confirmar consolidación</h2>
                <form method="POST" action="{{ route('projects.closure.lessons.confirm', $project) }}" class="mt-4 space-y-4" novalidate>
                    @csrf
                    <x-form-field name="summary" label="Resumen general (qué haría distinto)" type="textarea" :required="true" :value="$consolidation?->summary" />
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Confirmar consolidación</button>
                </form>
            </section>
        @endif
    </div>
@endsection
