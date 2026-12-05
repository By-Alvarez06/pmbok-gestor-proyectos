@extends('layouts.app')

@section('title', $change->title.' · Solicitud de cambio | Gestor PMBOK')

@php
    use App\Enums\ChangeRequestType;

    $control = 'mt-1.5 block w-full min-h-12 rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950';
    $statusClass = [
        'borrador' => 'border-slate-300 bg-slate-100 text-slate-900',
        'pendiente' => 'border-amber-400 bg-amber-50 text-amber-950',
        'aprobada' => 'border-emerald-400 bg-emerald-50 text-emerald-900',
        'rechazada' => 'border-rose-400 bg-rose-50 text-rose-900',
    ];
    $opLabels = ['add' => 'Agregar', 'update' => 'Modificar', 'remove' => 'Quitar'];
    $fieldLabels = ['code' => 'Código', 'name' => 'Nombre', 'description' => 'Descripción', 'priority' => 'Prioridad', 'category' => 'Categoría', 'amount' => 'Monto', 'start_date' => 'Inicio', 'end_date' => 'Fin'];
    $itemNames = collect($items)->mapWithKeys(fn ($item) => [(string) ($item['id'] ?? '') => (string) ($item['name'] ?? '')])->all();
    $areas = ['scope' => 'Alcance', 'schedule' => 'Cronograma', 'cost' => 'Costo'];
    $type = $change->type;
    $ops = match ($type) {
        ChangeRequestType::Alcance => ['add' => 'Agregar elemento', 'update' => 'Modificar elemento', 'remove' => 'Quitar elemento'],
        ChangeRequestType::Costo => ['add' => 'Agregar partida', 'update' => 'Modificar partida'],
        ChangeRequestType::Cronograma => ['update' => 'Modificar fechas'],
    };
    $url = route('projects.control.changes.show', [$project, $change]);
@endphp

@section('content')
    <div class="space-y-6">
        <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wide text-slate-700">{{ $project->code }} · {{ $project->name }}</p>
            <h1 id="contenido-principal" tabindex="-1" class="mt-1 text-2xl font-bold text-slate-950">{{ $change->title }}</h1>
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                <span>Solicitud de cambio de {{ mb_strtolower($type->label()) }}</span>
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $statusClass[$change->status->value] }}">{{ $change->status->label() }}</span>
                <a href="{{ route('projects.control.changes.index', $project) }}" class="text-blue-900 underline underline-offset-2">Volver a las solicitudes</a>
            </p>
        </div>

        @include('projects.partials.initiation-nav', ['project' => $project])
        @include('projects.control.partials.subnav', ['project' => $project])

        @error('control')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @if ($hasPendingTransition)
            <p role="status" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">Hay una solicitud de paso de fase pendiente de la PMO: la solicitud de cambio queda en solo lectura hasta que se resuelva.</p>
        @endif

        @if ($change->decision)
            <section aria-labelledby="decision-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="decision-titulo" class="text-lg font-semibold text-slate-950">Decisión</h2>
                <p class="mt-2 text-sm text-slate-800">
                    {{ $change->status->label() }} por {{ $change->decision['by_name'] ?? '—' }} el {{ \Illuminate\Support\Carbon::parse($change->decision['at'] ?? now())->format('Y-m-d H:i') }} (UTC).
                    @if (! empty($change->decision['baseline_version']))
                        Creó la <a href="{{ route('projects.control.baselines.show', [$project, $change->decision['baseline_version']]) }}" class="text-blue-900 underline underline-offset-2">versión {{ $change->decision['baseline_version'] }}</a> de la línea base.
                    @endif
                </p>
                @if (! empty($change->decision['note']))
                    <p class="mt-2 text-sm text-slate-900">{{ $change->decision['note'] }}</p>
                @endif
            </section>
        @endif

        <section aria-labelledby="detalle-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 id="detalle-titulo" class="text-lg font-semibold text-slate-950">Detalle y análisis de impacto</h2>
            <dl class="mt-3 grid gap-3 text-sm md:grid-cols-2">
                <div class="md:col-span-2"><dt class="font-semibold text-slate-900">Descripción</dt><dd class="mt-0.5 text-slate-800">{{ $change->description }}</dd></div>
                <div class="md:col-span-2"><dt class="font-semibold text-slate-900">Justificación</dt><dd class="mt-0.5 text-slate-800">{{ $change->justification }}</dd></div>
                @foreach ($areas as $key => $label)
                    <div><dt class="font-semibold text-slate-900">Impacto en {{ mb_strtolower($label) }}</dt><dd class="mt-0.5 text-slate-800">{{ $change->impact[$key] ?: 'Sin completar' }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="cambios-titulo" class="space-y-3">
            <h2 id="cambios-titulo" class="text-lg font-semibold text-slate-950">Cambios propuestos ({{ count($change->changes) }})</h2>
            @if ($change->changes === [])
                <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-6 text-sm text-slate-700">Aún no hay cambios propuestos.</p>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
                    <table class="min-w-full text-left text-sm">
                        <caption class="sr-only">Cambios propuestos por la solicitud</caption>
                        <thead class="bg-slate-100 text-slate-900">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Operación</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Elemento</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Valores propuestos</th>
                                @if ($isDraft && $canEdit)<th scope="col" class="px-4 py-3 font-semibold">Acciones</th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($change->changes as $index => $entry)
                                <tr>
                                    <th scope="row" class="px-4 py-3 font-semibold text-slate-950">{{ $opLabels[$entry['op']] ?? $entry['op'] }}</th>
                                    <td class="px-4 py-3 text-slate-800">{{ ($entry['item_id'] ?? null) ? ($itemNames[$entry['item_id']] ?? $entry['item_id']) : 'Elemento nuevo' }}</td>
                                    <td class="px-4 py-3 text-slate-800">
                                        @forelse ($entry['fields'] ?? [] as $field => $value)
                                            <span class="mr-3 inline-block">{{ $fieldLabels[$field] ?? $field }}: <strong>{{ $value }}</strong></span>
                                        @empty
                                            —
                                        @endforelse
                                    </td>
                                    @if ($isDraft && $canEdit)
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('projects.control.changes.items.destroy', [$project, $change, $index]) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">Quitar<span class="sr-only"> el cambio {{ $index + 1 }}</span></button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($isDraft && $canEdit)
            <section aria-labelledby="agregar-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="agregar-titulo" class="text-lg font-semibold text-slate-950">Agregar cambio</h2>
                <form method="POST" action="{{ route('projects.control.changes.items.store', [$project, $change]) }}" class="mt-4 grid gap-4 md:grid-cols-2" novalidate>
                    @csrf
                    @if (count($ops) === 1)
                        <input type="hidden" name="op" value="{{ array_key_first($ops) }}">
                    @else
                        <div>
                            <label for="op" class="block text-sm font-semibold text-slate-900">Operación <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></label>
                            <select id="op" name="op" class="{{ $control }}" @error('op') aria-invalid="true" aria-describedby="op-error" @enderror>
                                <option value="">Selecciona…</option>
                                @foreach ($ops as $value => $label)
                                    <option value="{{ $value }}" @selected(old('op') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('op')<p id="op-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    <div>
                        <label for="item_id" class="block text-sm font-semibold text-slate-900">Elemento de la línea base</label>
                        <p id="item_id-hint" class="mt-1 text-sm text-slate-700">Obligatorio al modificar o quitar; vacío al agregar.</p>
                        <select id="item_id" name="item_id" aria-describedby="item_id-hint" class="{{ $control }}">
                            <option value="">— Ninguno (elemento nuevo) —</option>
                            @foreach ($items as $item)
                                <option value="{{ $item['id'] }}" @selected(old('item_id') === $item['id'])>{{ $item['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($type === ChangeRequestType::Alcance)
                        <x-form-field name="code" label="Código EDT" :required="$approach === 'predictivo'" />
                        <x-form-field name="name" label="Nombre" />
                        <div class="md:col-span-2"><x-form-field name="description" label="Descripción" type="textarea" /></div>
                        <div>
                            <label for="priority" class="block text-sm font-semibold text-slate-900">Prioridad @if ($approach === 'agil')<span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>@endif</label>
                            <select id="priority" name="priority" class="{{ $control }}">
                                <option value="">Sin prioridad</option>
                                @foreach ($priorities as $value => $label)
                                    <option value="{{ $value }}" @selected(old('priority') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif ($type === ChangeRequestType::Cronograma)
                        <x-form-field name="start_date" label="Nuevo inicio" type="date" />
                        <x-form-field name="end_date" label="Nuevo fin" type="date" hint="En un hito el fin es igual al inicio." />
                    @else
                        <x-form-field name="name" label="Nombre de la partida" />
                        <div>
                            <label for="category" class="block text-sm font-semibold text-slate-900">Categoría</label>
                            <select id="category" name="category" class="{{ $control }}">
                                <option value="">Sin cambio</option>
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <x-form-field name="amount" label="Monto" type="number" :attrs="['step' => '0.01', 'min' => '0']" />
                    @endif

                    <div class="flex items-end md:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Agregar cambio</button>
                    </div>
                </form>
            </section>

            <section aria-labelledby="editar-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="editar-titulo" class="text-lg font-semibold text-slate-950">Editar solicitud</h2>
                <form method="POST" action="{{ $url }}" class="mt-4 grid gap-4 md:grid-cols-2" novalidate>
                    @csrf @method('PUT')
                    <div class="md:col-span-2"><x-form-field name="title" label="Título" :required="true" :value="$change->title" /></div>
                    <div class="md:col-span-2"><x-form-field name="description" label="Descripción del cambio" type="textarea" :required="true" :value="$change->description" id="edit-description" /></div>
                    <div class="md:col-span-2"><x-form-field name="justification" label="Justificación" type="textarea" :required="true" :value="$change->justification" id="edit-justification" /></div>
                    <x-form-field name="impact_scope" label="Impacto en el alcance" type="textarea" :value="$change->impact['scope'] ?? ''" />
                    <x-form-field name="impact_schedule" label="Impacto en el cronograma" type="textarea" :value="$change->impact['schedule'] ?? ''" />
                    <x-form-field name="impact_cost" label="Impacto en el costo" type="textarea" :value="$change->impact['cost'] ?? ''" />
                    <div class="flex flex-wrap items-end gap-3 md:col-span-2">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">Guardar cambios</button>
                    </div>
                </form>

                <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-200 pt-4">
                    <form method="POST" action="{{ $url.'/enviar' }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Enviar a decisión</button>
                    </form>
                    <form method="POST" action="{{ $url }}">
                        @csrf @method('DELETE')
                        <button type="submit"
                                data-confirm-dialog="confirm-change-dialog"
                                data-confirm-text="Se eliminará el borrador «{{ $change->title }}». La acción queda en la bitácora."
                                data-confirm-action-label="Eliminar"
                                class="inline-flex min-h-11 items-center rounded-lg border border-rose-300 px-5 py-2 text-sm font-semibold text-rose-900 hover:bg-rose-50">Eliminar borrador</button>
                    </form>
                </div>
            </section>

            <x-confirm-dialog id="confirm-change-dialog" title="Eliminar solicitud" />
        @endif

        @if ($canDecide)
            <section aria-labelledby="registrar-titulo" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 id="registrar-titulo" class="text-lg font-semibold text-slate-950">Registrar decisión</h2>
                <form method="POST" action="{{ $url.'/decision' }}" class="mt-4 space-y-4" novalidate>
                    @csrf @method('PATCH')
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-900">Decisión <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span></legend>
                        <div class="mt-2 flex flex-wrap gap-5">
                            <label class="inline-flex min-h-11 items-center gap-2 text-sm text-slate-900"><input type="radio" name="decision" value="aprobada" @checked(old('decision') === 'aprobada') class="size-5"> Aprobar</label>
                            <label class="inline-flex min-h-11 items-center gap-2 text-sm text-slate-900"><input type="radio" name="decision" value="rechazada" @checked(old('decision') === 'rechazada') class="size-5"> Rechazar</label>
                        </div>
                        @error('decision')<p role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-form-field name="note" label="Nota o motivo" type="textarea" hint="Obligatorio al rechazar." />
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Guardar decisión</button>
                </form>
            </section>
        @endif
    </div>
@endsection
