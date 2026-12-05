<li class="rounded-lg border border-slate-300 bg-white p-3 text-sm shadow-xs">
    <p class="font-semibold text-slate-950">{{ $task->name }}</p>
    <dl class="mt-1 space-y-0.5 text-slate-800">
        <div class="flex gap-1"><dt class="font-medium">Responsable:</dt><dd>{{ $task->assignee_name }}</dd></div>
        <div class="flex gap-1"><dt class="font-medium">Fechas:</dt><dd>{{ $task->start_date }} a {{ $task->end_date }}</dd></div>
        @if ($sourceLabel($task))
            <div class="flex gap-1"><dt class="sr-only">Vínculo</dt><dd>{{ $sourceLabel($task) }}</dd></div>
        @endif
    </dl>
    <p class="mt-2 text-slate-900">
        <label for="avance-{{ $task->getKey() }}" class="font-medium">Avance: {{ $task->progress }} %</label>
        <progress id="avance-{{ $task->getKey() }}" value="{{ $task->progress }}" max="100" class="mt-1 block h-2 w-full">{{ $task->progress }} %</progress>
    </p>

    @if ($canEdit)
        <form method="POST" action="{{ route('projects.execution.tasks.move', [$project, $task]) }}" class="mt-3 space-y-2">
            @csrf
            @method('PATCH')
            <div>
                <label for="mover-avance-{{ $task->getKey() }}" class="block text-xs font-semibold text-slate-900">Nuevo avance (0 a 99 %, opcional)</label>
                <input id="mover-avance-{{ $task->getKey() }}" name="progress" type="number" min="0" max="99" inputmode="numeric"
                       class="mt-1 min-h-10 w-24 rounded-lg border border-slate-500 bg-white px-2 py-1 text-sm text-slate-950">
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($statuses as $target)
                    @if ($target !== $status)
                        <button type="submit" name="status" value="{{ $target->value }}"
                                class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                            Mover a {{ $target->label() }}<span class="sr-only"> la tarea {{ $task->name }}</span>
                        </button>
                    @endif
                @endforeach
            </div>
        </form>

        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ route('projects.execution.show', [$project, 'editar' => $task->getKey()]) }}#formulario-tarea"
               class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-3 py-1.5 font-semibold text-slate-900 hover:bg-slate-100">Editar<span class="sr-only"> la tarea {{ $task->name }}</span></a>
            <form method="POST" action="{{ route('projects.execution.tasks.destroy', [$project, $task]) }}">
                @csrf
                @method('DELETE')
                <button type="submit"
                        data-confirm-dialog="confirm-execution-dialog"
                        data-confirm-text="Se eliminará la tarea «{{ $task->name }}». La acción queda en la bitácora."
                        data-confirm-action-label="Eliminar"
                        class="inline-flex min-h-10 items-center rounded-lg border border-rose-300 px-3 py-1.5 font-semibold text-rose-800 hover:bg-rose-50">Eliminar<span class="sr-only"> la tarea {{ $task->name }}</span></button>
            </form>
        </div>
    @endif
</li>
