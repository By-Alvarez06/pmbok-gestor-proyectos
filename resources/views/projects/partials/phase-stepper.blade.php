<section aria-label="Progreso del ciclo de vida" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-base font-semibold text-slate-950">
            Ciclo de vida PMBOK 7 · Fase actual: {{ $project->current_phase->label() }}
        </h2>
        <p class="text-sm font-medium text-slate-700">
            Entregables obligatorios completos: {{ $readiness->requiredCompleted }} / {{ $readiness->requiredTotal }}
        </p>
    </div>

    <nav aria-label="Progreso del ciclo de vida del proyecto">
        <ol class="grid gap-3 sm:grid-cols-5">
            @foreach ($readiness->phasesSummary as $phaseStep)
                <li
                    @if ($phaseStep['state'] === 'current') aria-current="step" @endif
                    class="rounded-lg border p-3 text-sm {{ match ($phaseStep['state']) {
                        'completed' => 'border-emerald-300 bg-emerald-50 text-emerald-950',
                        'current' => 'border-blue-600 bg-blue-50 text-blue-950 ring-2 ring-blue-600/20',
                        default => 'border-slate-200 bg-slate-50 text-slate-700',
                    } }}"
                >
                    <p class="text-xs font-semibold uppercase tracking-wide">
                        {{ $phaseStep['phase']->order() }}. {{ match ($phaseStep['state']) {
                            'completed' => 'Completada',
                            'current' => 'Actual',
                            default => 'Pendiente',
                        } }}
                    </p>
                    <p class="mt-1 font-bold">{{ $phaseStep['phase']->label() }}</p>
                </li>
            @endforeach
        </ol>
    </nav>

    @if ($project->isActive())
        @if ($readiness->missingRequired !== [])
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                <p class="font-semibold">Pendientes obligatorios para solicitar el paso de fase:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    @foreach ($readiness->missingRequired as $missing)
                        <li>{{ $missing->name }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif ($readiness->pendingTransition === null)
            <p class="text-sm font-medium text-emerald-900">
                Todos los entregables obligatorios de {{ $project->current_phase->label() }} están completos.
            </p>
        @endif
    @endif
</section>
