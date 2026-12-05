@props(['name', 'label', 'id' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'readonly' => false, 'attrs' => []])

@php
    $id ??= $name;
    $current = old($name, $value);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($errors->has($name) ? $id.'-error' : ''));
    $control = 'mt-1.5 block w-full rounded-lg border border-slate-500 bg-white px-3.5 py-2.5 text-base text-slate-950 disabled:bg-slate-100 disabled:text-slate-800';
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-semibold text-slate-900">
        {{ $label }}
        @if ($required)
            <span aria-hidden="true" class="text-rose-700">*</span><span class="sr-only">(obligatorio)</span>
        @endif
    </label>

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-sm text-slate-700">{{ $hint }}</p>
    @endif

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4"
                  @disabled($readonly)
                  @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                  @error($name) aria-invalid="true" @enderror
                  {{ $attributes->merge(['class' => $control]) }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $current }}"
               @disabled($readonly)
               @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
               @error($name) aria-invalid="true" @enderror
               @foreach ($attrs as $attr => $attrValue) {{ $attr }}="{{ $attrValue }}" @endforeach
               {{ $attributes->merge(['class' => 'min-h-12 '.$control]) }}>
    @endif

    @error($name)
        <p id="{{ $id }}-error" role="alert" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>
    @enderror
</div>
