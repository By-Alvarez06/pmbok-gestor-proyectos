@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $currentSource = old('source', $editing && $editing->source_type ? $editing->source_type.':'.$editing->source_id : '');
    $currentAssignee = old('assignee_id', $editing?->assignee_id);
@endphp

<section id="formulario-tarea" aria-labelledby="formulario-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
    <h2 id="formulario-titulo" class="text-lg font-semibold text-slate-950">{{ $editing ? 'Editar tarea' : 'Añadir tarea' }}</h2>

    <form method="POST" novalidate class="space-y-5"
          action="{{ $editing ? route('projects.execution.tasks.update', [$project, $editing]) : route('projects.execution.tasks.store', $project) }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-form-field name="name" label="Nombre de la tarea" :required="true" :value="$editing?->name" />

        @if ($activities !== [] || $scopeItems !== [])
            <div>
                <label for="source" class="block text-sm font-semibold text-slate-900">Vínculo con la línea base</label>
                <select id="source" name="source" class="{{ $control }}">
                    <option value="">Sin vínculo</option>
                    @if ($activities !== [])
                        <optgroup label="Actividades del cronograma">
                            @foreach ($activities as $activity)
                                <option value="activity:{{ $activity['id'] }}" @selected($currentSource === 'activity:'.$activity['id'])>{{ $activity['name'] }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                    @if ($scopeItems !== [])
                        <optgroup label="Alcance (EDT o backlog)">
                            @foreach ($scopeItems as $item)
                                <option value="scope:{{ $item['id'] }}" @selected($currentSource === 'scope:'.$item['id'])>{{ $item['name'] }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
            </div>
        @endif

        @if ($team !== [])
            <div>
                <label for="assignee_id" class="block text-sm font-semibold text-slate-900">
                    Responsable <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>
                </label>
                <select id="assignee_id" name="assignee_id" class="{{ $control }}"
                        @error('assignee_id') aria-invalid="true" aria-describedby="assignee_id-error" @enderror>
                    <option value="">Selecciona…</option>
                    @foreach ($team as $member)
                        <option value="{{ $member['id'] }}" @selected((string) $currentAssignee === (string) $member['id'])>{{ $member['name'] }} ({{ $member['role'] }})</option>
                    @endforeach
                </select>
                @error('assignee_id')<p id="assignee_id-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
            </div>
        @else
            <x-form-field name="assignee_name" label="Responsable" :required="true" :value="$editing?->assignee_name" hint="No hay equipo congelado en la planificación: escribe el nombre." />
        @endif

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form-field name="start_date" label="Inicio" type="date" :required="true" :value="$editing?->start_date" />
            <x-form-field name="end_date" label="Fin" type="date" :required="true" :value="$editing?->end_date" />
        </div>

        @if ($editing && $editing->status !== \App\Enums\TaskStatus::Hecha)
            <x-form-field name="progress" label="Avance (%)" type="number" :value="$editing->progress"
                          hint="De 0 a 99. Para completar la tarea muévela a «Hecha»."
                          :attrs="['min' => '0', 'max' => '99', 'inputmode' => 'numeric']" />
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                {{ $editing ? 'Guardar cambios' : 'Añadir tarea' }}
            </button>
            @if ($editing)
                <a href="{{ route('projects.execution.show', $project) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Cancelar edición</a>
            @endif
        </div>
    </form>
</section>
