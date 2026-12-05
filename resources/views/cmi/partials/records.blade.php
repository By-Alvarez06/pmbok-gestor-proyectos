@php
    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $canEdit = auth()->user()?->can('editScorecardData', $scorecard->project) ?? false;
@endphp
<section aria-labelledby="registros-titulo" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
    <h2 id="registros-titulo" class="text-lg font-semibold text-slate-950">Registros de cliente y aprendizaje</h2>
    @error('scorecard')
        <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
    @enderror
    @if (! $canEdit)
        <p role="status" class="text-sm text-slate-700">Solo el gerente asignado registra estos datos, con el proyecto activo.</p>
    @endif

    @foreach ([
        ['key' => 'satisfaccion', 'title' => 'Satisfacción del sponsor', 'rows' => $records['satisfactions'], 'summary' => fn ($r) => $r->score.' / 5'.($r->comment ? ' · '.$r->comment : '')],
        ['key' => 'capacitacion', 'title' => 'Capacitación', 'rows' => $records['trainings'], 'summary' => fn ($r) => $r->hours.' h · '.$r->description],
        ['key' => 'equipo', 'title' => 'Movimientos de equipo', 'rows' => $records['movements'], 'summary' => fn ($r) => ucfirst($r->type).' · '.$r->person],
    ] as $block)
        <div class="space-y-2">
            <h3 class="text-base font-semibold text-slate-950">{{ $block['title'] }} ({{ count($block['rows']) }})</h3>
            @if ($block['rows'] === [])
                <p class="text-sm text-slate-700">Aún no hay registros.</p>
            @else
                <ul class="space-y-1 text-sm">
                    @foreach ($block['rows'] as $row)
                        <li class="flex flex-wrap items-center gap-3">
                            <span class="font-medium text-slate-950">{{ $row->date }}</span>
                            <span class="text-slate-800">{{ ($block['summary'])($row) }}</span>
                            @if ($canEdit)
                                <form method="POST" action="{{ route('projects.cmi.record.destroy', [$scorecard->project, $block['key'], (string) $row->getKey()]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="min-h-11 rounded-lg border border-rose-300 px-3 text-sm font-semibold text-rose-900 hover:bg-rose-50">Eliminar<span class="sr-only"> registro del {{ $row->date }}</span></button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach

    @if ($canEdit)
        <div class="grid gap-6 lg:grid-cols-3">
            <form method="POST" action="{{ route('projects.cmi.satisfaction.store', $scorecard->project) }}" class="space-y-3" novalidate>
                @csrf
                <h3 class="text-base font-semibold text-slate-950">Registrar satisfacción</h3>
                <x-form-field name="score" label="Puntuación (1 a 5)" type="number" required :attrs="['min' => 1, 'max' => 5, 'step' => 1]" />
                <x-form-field name="date" label="Fecha" type="date" required />
                <x-form-field name="comment" label="Comentario" />
                <button type="submit" class="min-h-11 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800">Guardar valoración</button>
            </form>
            <form method="POST" action="{{ route('projects.cmi.training.store', $scorecard->project) }}" class="space-y-3" novalidate>
                @csrf
                <h3 class="text-base font-semibold text-slate-950">Registrar capacitación</h3>
                <x-form-field name="description" label="Descripción" required />
                <x-form-field name="hours" label="Horas" type="number" required :attrs="['min' => 0.5, 'step' => 0.5]" />
                <x-form-field name="date" id="training-date" label="Fecha" type="date" required />
                <button type="submit" class="min-h-11 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800">Guardar capacitación</button>
            </form>
            <form method="POST" action="{{ route('projects.cmi.movement.store', $scorecard->project) }}" class="space-y-3" novalidate>
                @csrf
                <h3 class="text-base font-semibold text-slate-950">Registrar movimiento de equipo</h3>
                <div>
                    <label for="movement-type" class="block text-sm font-semibold text-slate-900">Tipo <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                    <select id="movement-type" name="type" class="{{ $control }}">
                        <option value="alta" @selected(old('type') === 'alta')>Alta</option>
                        <option value="baja" @selected(old('type') === 'baja')>Baja</option>
                    </select>
                </div>
                <x-form-field name="person" label="Persona" required />
                <x-form-field name="date" id="movement-date" label="Fecha" type="date" required />
                <button type="submit" class="min-h-11 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800">Guardar movimiento</button>
            </form>
        </div>
    @endif
</section>
