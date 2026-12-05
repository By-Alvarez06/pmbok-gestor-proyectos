@php
    use App\Enums\InfluenceLevel;
    use App\Enums\StakeholderQuadrant;

    $possibleDuplicate = $errors->has('confirm_duplicate');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" novalidate>
    @csrf
    @if ($stakeholder)
        @method('PUT')
    @endif

    <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:grid-cols-2">
        <legend class="px-1 text-base font-semibold text-slate-950">Datos del interesado</legend>
        <x-form-field name="name" label="Nombre" :required="true" :value="$stakeholder?->name" autocomplete="off" />
        <x-form-field name="role" label="Rol en el proyecto" :required="true" :value="$stakeholder?->role" />
        <x-form-field name="organization" label="Organización" hint="Opcional." :value="$stakeholder?->organization" />
        <x-form-field name="contact" label="Contacto" hint="Opcional. Correo o teléfono; no se copia a la bitácora." :value="$stakeholder?->contact" autocomplete="off" />
    </fieldset>

    @if ($possibleDuplicate)
        <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <p class="font-semibold">Posible interesado duplicado.</p>
            <div class="mt-2 flex items-center gap-2">
                <input id="confirm_duplicate" name="confirm_duplicate" type="checkbox" value="1" class="size-5 rounded border-slate-500">
                <label for="confirm_duplicate" class="font-medium">Registrar de todos modos</label>
            </div>
        </div>
    @endif

    <fieldset class="grid gap-5 rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:grid-cols-2">
        <legend class="px-1 text-base font-semibold text-slate-950">Poder e interés</legend>
        @foreach (['power' => 'Poder sobre el proyecto', 'interest' => 'Interés en el proyecto'] as $field => $label)
            <div>
                <label for="{{ $field }}" class="block text-sm font-semibold text-slate-900">
                    {{ $label }} <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>
                </label>
                <select id="{{ $field }}" name="{{ $field }}"
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror
                        class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950">
                    <option value="">Selecciona…</option>
                    @foreach (InfluenceLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected(old($field, $stakeholder?->{$field}?->value) === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </select>
                @error($field)
                    <p id="{{ $field }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <div class="sm:col-span-2 rounded-lg bg-slate-50 p-4 text-sm text-slate-800">
            <p class="font-semibold">Estrategias sugeridas por cuadrante</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach (StakeholderQuadrant::cases() as $quadrant)
                    <li><span class="font-medium">{{ $quadrant->description() }}:</span> {{ $quadrant->suggestedStrategy() }}</li>
                @endforeach
            </ul>
        </div>

        <div class="sm:col-span-2 space-y-5">
            <x-form-field name="engagement_strategy" label="Estrategia de involucramiento" type="textarea"
                          hint="Si la dejas vacía se usará la estrategia sugerida del cuadrante."
                          :value="$stakeholder?->engagement_strategy" />
            <x-form-field name="notes" label="Notas" type="textarea" hint="Opcional." :value="$stakeholder?->notes" />
        </div>
    </fieldset>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            {{ $stakeholder ? 'Guardar cambios' : 'Registrar interesado' }}
        </button>
        <a href="{{ route('projects.stakeholders.index', $project) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
            Cancelar
        </a>
    </div>
</form>
