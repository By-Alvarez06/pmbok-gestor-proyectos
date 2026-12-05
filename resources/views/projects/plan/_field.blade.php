@php
    $name = $field['name'];
    $id = 'plan_'.$name;
    $current = old($name, $value);
    $required = $field['required'];
    $hint = $field['hint'] ?? null;
    $describedBy = trim(($hint ? $id.'-hint ' : '').($errors->has($name) ? $id.'-error' : ''));
    $control = 'mt-1.5 block w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950 min-h-12';
@endphp

@if (in_array($field['type'], ['text', 'textarea', 'number', 'date'], true))
    <x-form-field :name="$name" :id="$id" :label="$field['label']" :type="$field['type']" :required="$required" :hint="$hint" :value="$current"
                  :attrs="$field['type'] === 'number' ? ['step' => '0.01', 'min' => '0', 'inputmode' => 'decimal'] : []" />
@elseif ($field['type'] === 'select')
    <div>
        <label for="{{ $id }}" class="block text-sm font-semibold text-slate-900">
            {{ $field['label'] }}
            @if ($required)<span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>@endif
        </label>
        @if ($hint)<p id="{{ $id }}-hint" class="mt-1 text-sm text-slate-700">{{ $hint }}</p>@endif
        <select id="{{ $id }}" name="{{ $name }}" class="{{ $control }}"
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                @error($name) aria-invalid="true" @enderror>
            <option value="">Selecciona…</option>
            @foreach ($field['options'] as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
        </select>
        @error($name)<p id="{{ $id }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
    </div>
@elseif ($field['type'] === 'checkbox')
    <div>
        <input type="hidden" name="{{ $name }}" value="0">
        <div class="flex items-center gap-2">
            <input id="{{ $id }}" name="{{ $name }}" type="checkbox" value="1" class="size-5 rounded border-slate-500"
                   @checked(filter_var($current, FILTER_VALIDATE_BOOLEAN))
                   @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
            <label for="{{ $id }}" class="text-sm font-semibold text-slate-900">{{ $field['label'] }}</label>
        </div>
        @if ($hint)<p id="{{ $id }}-hint" class="mt-1 text-sm text-slate-700">{{ $hint }}</p>@endif
        @error($name)<p id="{{ $id }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
    </div>
@else
    @php($selected = array_map('strval', (array) $current))
    <fieldset>
        <legend class="text-sm font-semibold text-slate-900">{{ $field['label'] }}</legend>
        @if ($field['options'] === [])
            <p class="mt-1 text-sm italic text-slate-700">Aún no hay opciones disponibles.</p>
        @else
            <div class="mt-1.5 flex flex-wrap gap-x-5 gap-y-1">
                @foreach ($field['options'] as $optionValue => $optionLabel)
                    <label class="inline-flex min-h-10 items-center gap-2 text-sm text-slate-900">
                        <input type="checkbox" name="{{ $name }}[]" value="{{ $optionValue }}" class="size-5 rounded border-slate-500" @checked(in_array((string) $optionValue, $selected, true))>
                        {{ $optionLabel }}
                    </label>
                @endforeach
            </div>
        @endif
        @error($name)<p role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
    </fieldset>
@endif
