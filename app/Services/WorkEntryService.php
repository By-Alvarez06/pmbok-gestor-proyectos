<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Horas y costos reales por tarea (spec 007, US2).
 */
final class WorkEntryService
{
    private const int NOTE_MAX = 300;

    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExecutionGuard $guard,
        private readonly BaselineService $baseline,
        private readonly ExecutionDeliverableSync $deliverableSync,
    ) {}

    /**
     * Entradas del proyecto, de la más reciente a la más antigua.
     *
     * @return list<WorkEntry>
     */
    public function list(Project $project): array
    {
        return WorkEntry::query()->where('project_id', (string) $project->getKey())->orderByDesc('date')->orderByDesc('_id')->get()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): WorkEntry
    {
        $this->guard->assertWritable($project);
        $task = $this->task($project, $data['task_id'] ?? null);

        $entry = WorkEntry::query()->create([
            'project_id' => (string) $project->getKey(),
            'task_id' => (string) $task->getKey(),
            ...$this->normalize($project, $data),
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'work_entry.created', $entry, null, $this->snapshot($entry), $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $entry;
    }

    /**
     * La tarea de una entrada no cambia: se ignora `task_id` en los datos.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, WorkEntry $entry, array $data, ?string $ipAddress = null): WorkEntry
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $entry);

        $before = $this->snapshot($entry);
        $entry->update($this->normalize($project, $data));

        $after = $this->snapshot($entry->refresh());
        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit($actor, 'work_entry.updated', $entry, array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)), $ipAddress);
        }

        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $entry;
    }

    public function delete(User $actor, Project $project, WorkEntry $entry, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $entry);

        $before = $this->snapshot($entry);
        $entry->delete();

        $this->audit($actor, 'work_entry.deleted', $entry, $before, null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);
    }

    private function task(Project $project, mixed $taskId): ProjectTask
    {
        $task = is_string($taskId) && $taskId !== ''
            ? ProjectTask::query()->where('project_id', (string) $project->getKey())->where('_id', $taskId)->first()
            : null;

        return $task instanceof ProjectTask ? $task : throw new DomainException('La tarea indicada no existe en este proyecto.');
    }

    private function assertBelongs(Project $project, WorkEntry $entry): void
    {
        if ($entry->project_id !== (string) $project->getKey()) {
            throw new DomainException('La entrada de trabajo no pertenece a este proyecto.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{date: string, hours: float, cost: float, member_name: string, note: string|null}
     */
    private function normalize(Project $project, array $data): array
    {
        $rawDate = $data['date'] ?? null;
        if (! is_string($rawDate) || trim($rawDate) === '') {
            throw new DomainException('Indica la fecha del trabajo.');
        }
        $date = CarbonImmutable::parse($rawDate, 'UTC')->format('Y-m-d');
        if ($date > CarbonImmutable::now('UTC')->format('Y-m-d')) {
            throw new DomainException('La fecha del trabajo no puede ser futura.');
        }

        if (! is_numeric($data['hours'] ?? null) || (float) $data['hours'] <= 0) {
            throw new DomainException('Las horas deben ser mayores que cero.');
        }

        if (! is_numeric($data['cost'] ?? null)) {
            throw new DomainException('Indica el costo real (puede ser 0).');
        }
        if ((float) $data['cost'] < 0) {
            throw new DomainException('El costo no puede ser negativo.');
        }

        $note = is_string($data['note'] ?? null) && trim($data['note']) !== '' ? trim($data['note']) : null;
        if ($note !== null && mb_strlen($note) > self::NOTE_MAX) {
            throw new DomainException('La nota no puede superar '.self::NOTE_MAX.' caracteres.');
        }

        return [
            'date' => $date,
            'hours' => round((float) $data['hours'], 2),
            'cost' => round((float) $data['cost'], 2),
            'member_name' => $this->member($project, $data),
            'note' => $note,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function member(Project $project, array $data): string
    {
        $id = is_string($data['member_id'] ?? null) ? $data['member_id'] : '';
        if ($id !== '') {
            foreach ($this->baseline->team($project) as $member) {
                if (($member['id'] ?? null) === $id) {
                    return (string) $member['name'];
                }
            }

            throw new DomainException('El miembro debe pertenecer al equipo planificado.');
        }

        $name = is_string($data['member_name'] ?? null) ? trim($data['member_name']) : '';
        if ($name === '') {
            throw new DomainException('Indica la persona que realizó el trabajo.');
        }

        return $name;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(WorkEntry $entry): array
    {
        return [
            'entry_id' => (string) $entry->getKey(),
            'task_id' => $entry->task_id,
            'date' => $entry->date,
            'hours' => $entry->hours,
            'cost' => $entry->cost,
            'member_name' => $entry->member_name,
            'note' => $entry->note,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, WorkEntry $entry, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'work_entry',
            entityId: (string) $entry->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $entry->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
