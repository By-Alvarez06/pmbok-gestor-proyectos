@extends('layouts.app')

@section('title', 'Metas y umbrales del CMI | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold text-slate-950">Metas y umbrales del CMI</h1>
            <p class="mt-2 text-sm text-slate-700">Define la meta y los umbrales ámbar y rojo de cada indicador. El cambio se refleja de inmediato en todos los cuadros de mando y queda auditado.</p>
            <p class="mt-2 text-sm"><a href="{{ route('cmi.portfolio') }}" class="font-semibold text-blue-900 underline underline-offset-2">Volver al CMI del portafolio</a></p>
        </div>

        @error('scorecard')
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">{{ $message }}</div>
        @enderror

        @foreach (\App\Enums\CmiPerspective::cases() as $perspective)
            <section aria-labelledby="cfg-{{ $perspective->value }}" class="space-y-3">
                <h2 id="cfg-{{ $perspective->value }}" class="text-lg font-semibold text-slate-950">{{ $perspective->label() }}</h2>
                @foreach ($definitions as $definition)
                    @continue($definition->perspective !== $perspective)
                    <form method="POST" action="{{ route('admin.scorecard.update', $definition->key) }}" class="grid items-end gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-[2fr_1fr_1fr_1fr_auto]" novalidate>
                        @csrf @method('PUT')
                        <div>
                            <h3 class="text-base font-semibold text-slate-950">{{ $definition->name }}</h3>
                            <p class="text-sm text-slate-700">{{ $definition->directionLabel() }} · {{ $definition->customized ? 'Personalizado' : 'Valores por defecto' }}</p>
                        </div>
                        @foreach (['target' => 'Meta', 'warning' => 'Umbral ámbar', 'critical' => 'Umbral rojo'] as $field => $label)
                            <div>
                                <label for="{{ $definition->key }}-{{ $field }}" class="block text-sm font-semibold text-slate-900">{{ $label }}</label>
                                <input id="{{ $definition->key }}-{{ $field }}" name="{{ $field }}" type="number" step="any" value="{{ old($field, $definition->{$field}) }}"
                                       class="mt-1.5 block min-h-12 w-full rounded-lg border border-slate-400 bg-white px-3.5 py-2.5 text-base text-slate-950"
                                       @if ($errors->has($field) && old('_key', request()->route('key')) !== null) aria-invalid="true" @endif>
                            </div>
                        @endforeach
                        <div class="flex gap-2">
                            <button type="submit" class="min-h-11 rounded-lg bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800">Guardar<span class="sr-only"> {{ $definition->name }}</span></button>
                        </div>
                    </form>
                    @if ($definition->customized)
                        <form method="POST" action="{{ route('admin.scorecard.reset', $definition->key) }}" class="-mt-1">
                            @csrf @method('DELETE')
                            <button type="submit" class="min-h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-900 hover:bg-slate-100">Restablecer «{{ $definition->name }}»</button>
                        </form>
                    @endif
                @endforeach
            </section>
        @endforeach
        @if ($errors->hasAny(['target', 'warning', 'critical']))
            <div role="alert" class="rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                @foreach (['target', 'warning', 'critical'] as $field) @error($field) <p>{{ $message }}</p> @enderror @endforeach
            </div>
        @endif
    </div>
@endsection
