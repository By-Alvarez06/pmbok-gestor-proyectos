<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Tareas del tablero Kanban de ejecución (spec 007, US1).
 */
final class TaskService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExecutionGuard $guard,
        private readonly BaselineService $baseline,
        private readonly ExecutionDeliverableSync $deliverableSync,
    ) {}

    /**
     * Tareas del proyecto agrupadas por columna, en orden de creación.
     *
     * @return array<string, list<ProjectTask>>
     */
    public function board(Project $project): array
    {
        $board = [];
        foreach (TaskStatus::cases() as $status) {
            $board[$status->value] = [];
        }

        $tasks = ProjectTask::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->orderBy('_id')->get();
        foreach ($tasks as $task) {
            $board[$task->status->value][] = $task;
        }

        return $board;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): ProjectTask
    {
        $this->guard->assertWritable($project);
        $fields = $this->normalize($project, $data, TaskStatus::PorHacer, 0);

        $task = ProjectTask::query()->create([
            'project_id' => (string) $project->getKey(),
            ...$fields,
            'progress_history' => $this->withHistory([], $fields['progress']),
            'status' => TaskStatus::PorHacer->value,
            'created_by' => (string) $actor->getKey(),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'execution_task.created', $task, null, $this->snapshot($task), $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, ProjectTask $task, array $data, ?string $ipAddress = null): ProjectTask
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $task);

        $before = $this->snapshot($task);
        $fields = $this->normalize($project, $data, $task->status, $task->progress);
        $task->update([...$fields, 'progress_history' => $this->withHistory($task->progress_history, $fields['progress']), 'updated_by' => (string) $actor->getKey()]);

        $after = $this->snapshot($task->refresh());
        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) != $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit($actor, 'execution_task.updated', $task, array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)), $ipAddress);
        }

        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $task;
    }

    public function move(User $actor, Project $project, ProjectTask $task, TaskStatus $status, ?int $progress = null, ?string $ipAddress = null): ProjectTask
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $task);

        if ($status === TaskStatus::Hecha) {
            $newProgress = 100;
        } elseif ($task->status === TaskStatus::Hecha && ($progress === null || $progress >= 100)) {
            throw new DomainException('Al sacar la tarea de «Hecha» indica un avance menor a 100 %.');
        } else {
            $newProgress = $progress ?? $task->progress;
            if ($newProgress < 0 || $newProgress > 99) {
                throw new DomainException('El avance de una tarea que no está «Hecha» debe estar entre 0 y 99 %.');
            }
        }

        if ($task->status === $status && $task->progress === $newProgress) {
            return $task;
        }

        $old = ['task_id' => (string) $task->getKey(), 'status' => $task->status->value, 'progress' => $task->progress];
        $task->update([
            'status' => $status->value,
            'progress' => $newProgress,
            'progress_history' => $this->withHistory($task->progress_history, $newProgress),
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'execution_task.moved', $task, $old, ['task_id' => (string) $task->getKey(), 'status' => $status->value, 'progress' => $newProgress], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $task;
    }

    public function delete(User $actor, Project $project, ProjectTask $task, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $task);

        if (WorkEntry::query()->where('task_id', (string) $task->getKey())->exists()) {
            throw new DomainException('No puedes eliminar la tarea «'.$task->name.'»: tiene registros de trabajo.');
        }

        $before = $this->snapshot($task);
        $task->delete();

        $this->audit($actor, 'execution_task.deleted', $task, $before, null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);
    }

    /**
     * Historial de avance con una entrada por día; solo registra cambios de avance.
     *
     * @param  list<array{date: string, progress: int}>  $history
     * @return list<array{date: string, progress: int}>
     */
    private function withHistory(array $history, int $progress): array
    {
        $last = $history === [] ? null : $history[array_key_last($history)];
        if ($last !== null && $last['progress'] === $progress) {
            return $history;
        }

        $today = CarbonImmutable::now('UTC')->format('Y-m-d');
        $history = array_values(array_filter($history, static fn (array $entry): bool => $entry['date'] !== $today));
        $history[] = ['date' => $today, 'progress' => $progress];

        return $history;
    }

    private function assertBelongs(Project $project, ProjectTask $task): void
    {
        if ($task->project_id !== (string) $project->getKey()) {
            throw new DomainException('La tarea no pertenece a este proyecto.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(Project $project, array $data, TaskStatus $status, int $currentProgress): array
    {
        $name = is_string($data['name'] ?? null) ? trim($data['name']) : '';
        if ($name === '') {
            throw new DomainException('Indica el nombre de la tarea.');
        }

        [$sourceType, $sourceId] = $this->source($project, $data);
        [$assigneeId, $assigneeName] = $this->assignee($project, $data);

        $start = $this->date($data['start_date'] ?? null, 'inicio');
        $end = $this->date($data['end_date'] ?? null, 'fin');
        if ($end < $start) {
            throw new DomainException('La fecha de fin no puede ser anterior al inicio.');
        }

        if ($status === TaskStatus::Hecha) {
            $progress = 100;
        } else {
            $progress = isset($data['progress']) && $data['progress'] !== '' ? (int) $data['progress'] : $currentProgress;
            if ($progress >= 100) {
                throw new DomainException('Para completar la tarea muévela a «Hecha»; fuera de esa columna el avance es de 0 a 99 %.');
            }
            if ($progress < 0) {
                throw new DomainException('El avance no puede ser negativo.');
            }
        }

        return [
            'name' => $name,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'assignee_id' => $assigneeId,
            'assignee_name' => $assigneeName,
            'progress' => $progress,
            'start_date' => $start,
            'end_date' => $end,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null}
     */
    private function source(Project $project, array $data): array
    {
        $type = is_string($data['source_type'] ?? null) ? $data['source_type'] : '';
        $id = is_string($data['source_id'] ?? null) ? $data['source_id'] : '';
        if ($type === '' && $id === '') {
            return [null, null];
        }

        $items = match ($type) {
            'activity' => $this->baseline->activities($project),
            'scope' => $this->baseline->scopeItems($project),
            default => [],
        };

        foreach ($items as $item) {
            if (($item['id'] ?? null) === $id) {
                return [$type, $id];
            }
        }

        throw new DomainException('El vínculo con la línea base no existe.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string}
     */
    private function assignee(Project $project, array $data): array
    {
        $id = is_string($data['assignee_id'] ?? null) ? $data['assignee_id'] : '';
        if ($id !== '') {
            foreach ($this->baseline->team($project) as $member) {
                if (($member['id'] ?? null) === $id) {
                    return [$id, (string) $member['name']];
                }
            }

            throw new DomainException('El responsable debe ser un miembro del equipo planificado.');
        }

        $name = is_string($data['assignee_name'] ?? null) ? trim($data['assignee_name']) : '';
        if ($name === '') {
            throw new DomainException('Indica el responsable de la tarea.');
        }

        return [null, $name];
    }

    private function date(mixed $value, string $label): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new DomainException('Indica la fecha de '.$label.' de la tarea.');
        }

        return CarbonImmutable::parse($value, 'UTC')->format('Y-m-d');
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProjectTask $task): array
    {
        return [
            'task_id' => (string) $task->getKey(),
            'name' => $task->name,
            'source_type' => $task->source_type,
            'source_id' => $task->source_id,
            'assignee_id' => $task->assignee_id,
            'assignee_name' => $task->assignee_name,
            'status' => $task->status->value,
            'progress' => $task->progress,
            'start_date' => $task->start_date,
            'end_date' => $task->end_date,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, ProjectTask $task, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'execution_task',
            entityId: (string) $task->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $task->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
