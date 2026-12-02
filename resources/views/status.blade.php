@extends('layouts.app')

@section('title', $health->isOperational() ? 'Sistema operativo | Gestor PMBOK' : 'Estado degradado | Gestor PMBOK')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 id="contenido-principal" tabindex="-1" class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">
                    Estado del sistema
                </h1>
                <p class="mt-2 text-base text-slate-700">
                    Verificación en tiempo real de la disponibilidad de la aplicación web y su almacenamiento principal.
                </p>
            </div>
            <a href="{{ route('status.show') }}"
               class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 shadow-xs hover:bg-slate-100">
                Actualizar comprobación
            </a>
        </div>

        <section class="rounded-xl border p-6 shadow-xs {{ $health->isOperational() ? 'border-emerald-300 bg-emerald-50' : 'border-rose-300 bg-rose-50' }}">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if ($health->isOperational())
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    @else
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-700 text-white" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <h2 id="resumen-estado-titulo" class="text-lg font-bold {{ $health->isOperational() ? 'text-emerald-950' : 'text-rose-950' }}">
                            {{ $health->isOperational() ? 'Sistema operativo' : 'Estado degradado' }}
                        </h2>
                        <p class="text-sm {{ $health->isOperational() ? 'text-emerald-900' : 'text-rose-900' }}">
                            {{ $health->isOperational()
                                ? 'Todos los servicios esenciales responden con normalidad.'
                                : 'Al menos un componente esencial presenta fallos de disponibilidad.' }}
                        </p>
                    </div>
                </div>

                <dl class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-3 sm:gap-4">
                    <div>
                        <dt class="font-medium text-slate-700">Versión</dt>
                        <dd class="font-semibold text-slate-950">{{ $health->appVersion }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-700">Entorno</dt>
                        <dd class="font-semibold text-slate-950">{{ $health->environment }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-700">Comprobado (UTC)</dt>
                        <dd class="font-semibold text-slate-950">{{ $health->checkedAt->format('Y-m-d H:i:s') }}Z</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 id="componentes-titulo" class="text-lg font-semibold text-slate-950">
                Detalle de componentes
            </h2>

            <ul class="mt-4 divide-y divide-slate-200">
                @foreach ($health->checks as $check)
                    @php
                        $isOk = $check->status === 'ok';
                        $badgeLabel = $check->name === 'application'
                            ? ($isOk ? 'Operativa' : 'No disponible')
                            : ($isOk ? 'Disponible' : 'No disponible');
                    @endphp
                    <li class="flex flex-wrap items-center justify-between gap-4 py-4 first:pt-0 last:pb-0">
                        <div>
                            <p class="text-base font-semibold text-slate-950">{{ $check->label }}</p>
                            <p class="mt-1 text-sm text-slate-700">{{ $check->message }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            @if ($check->latencyMs !== null)
                                <span class="text-sm font-medium text-slate-700">{{ $check->latencyMs }} ms</span>
                            @endif
                            <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold {{ $isOk ? 'bg-emerald-100 text-emerald-950' : 'bg-rose-100 text-rose-950' }}">
                                <span aria-hidden="true">{{ $isOk ? '●' : '▲' }}</span>
                                <span>{{ $badgeLabel }}</span>
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
