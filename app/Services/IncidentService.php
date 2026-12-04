<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Incidentes operativos de la ejecución con prioridad, responsable y resolución (spec 007, US3).
 */
final class IncidentService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExecutionGuard $guard,
        private readonly ExecutionDeliverableSync $deliverableSync,
    ) {}

    /**
     * Incidentes del proyecto: abiertos primero, por prioridad y por antigüedad.
     *
     * @return list<Incident>
     */
    public function list(Project $project): array
    {
        $order = array_flip(array_map(static fn (IncidentPriority $priority): string => $priority->value, IncidentPriority::cases()));
        $incidents = Incident::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->orderBy('_id')->get()->all();

        usort($incidents, static fn (Incident $a, Incident $b): int => [$a->status === IncidentStatus::Abierto ? 0 : 1, $order[$a->priority->value]]
            <=> [$b->status === IncidentStatus::Abierto ? 0 : 1, $order[$b->priority->value]]);

        return $incidents;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): Incident
    {
        $this->guard->assertWritable($project);
        $fields = $this->normalize($project, $data);

        $incident = Incident::query()->create([
            'project_id' => (string) $project->getKey(),
            ...$fields,
            'status' => IncidentStatus::Abierto->value,
            'resolution' => null,
            'resolved_at' => null,
            'resolved_by_name' => null,
            'history' => [$this->entry('creado', $actor, null)],
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'incident.created', $incident, null, $this->snapshot($incident), $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $incident;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, Incident $incident, array $data, ?string $ipAddress = null): Incident
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $incident);

        $before = $this->snapshot($incident);
        $incident->update($this->normalize($project, $data));

        $after = $this->snapshot($incident->refresh());
        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit($actor, 'incident.updated', $incident, array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)), $ipAddress);
        }

        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $incident;
    }

    public function resolve(User $actor, Project $project, Incident $incident, string $resolution, ?string $ipAddress = null): Incident
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $incident);

        if ($incident->status !== IncidentStatus::Abierto) {
            throw new DomainException('Solo se puede resolver un incidente abierto.');
        }

        $resolution = trim($resolution);
        if ($resolution === '') {
            throw new DomainException('Indica el texto de la resolución del incidente.');
        }

        $now = CarbonImmutable::now('UTC')->toIso8601String();
        $incident->update([
            'status' => IncidentStatus::Resuelto->value,
            'resolution' => $resolution,
            'resolved_at' => $now,
            'resolved_by_name' => $actor->name,
            'history' => [...$incident->history, $this->entry('resuelto', $actor, $resolution)],
        ]);

        $this->audit($actor, 'incident.resolved', $incident, ['status' => IncidentStatus::Abierto->value], ['status' => IncidentStatus::Resuelto->value, 'resolution' => $resolution], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $incident;
    }

    public function reopen(User $actor, Project $project, Incident $incident, ?string $note = null, ?string $ipAddress = null): Incident
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $incident);

        if ($incident->status !== IncidentStatus::Resuelto) {
            throw new DomainException('Solo se puede reabrir un incidente resuelto.');
        }

        $note = $note !== null && trim($note) !== '' ? trim($note) : null;
        $incident->update([
            'status' => IncidentStatus::Abierto->value,
            'resolution' => null,
            'resolved_at' => null,
            'resolved_by_name' => null,
            'history' => [...$incident->history, $this->entry('reabierto', $actor, $note)],
        ]);

        $this->audit($actor, 'incident.reopened', $incident, ['status' => IncidentStatus::Resuelto->value], ['status' => IncidentStatus::Abierto->value, 'note' => $note], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);

        return $incident;
    }

    public function delete(User $actor, Project $project, Incident $incident, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $incident);

        $before = $this->snapshot($incident);
        $incident->delete();

        $this->audit($actor, 'incident.deleted', $incident, $before, null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);
    }

    private function assertBelongs(Project $project, Incident $incident): void
    {
        if ($incident->project_id !== (string) $project->getKey()) {
            throw new DomainException('El incidente no pertenece a este proyecto.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, description: string, priority: string, owner: string, task_id: string|null}
     */
    private function normalize(Project $project, array $data): array
    {
        $text = static fn (string $key): string => is_string($data[$key] ?? null) ? trim($data[$key]) : '';

        if ($text('title') === '') {
            throw new DomainException('Indica el título del incidente.');
        }
        if ($text('description') === '') {
            throw new DomainException('Indica la descripción del incidente.');
        }
        $priority = IncidentPriority::tryFrom($text('priority'));
        if (! $priority instanceof IncidentPriority) {
            throw new DomainException('Selecciona la prioridad del incidente.');
        }
        if ($text('owner') === '') {
            throw new DomainException('Indica el responsable del incidente.');
        }

        $taskId = $text('task_id');
        if ($taskId !== '' && ! ProjectTask::query()->where('project_id', (string) $project->getKey())->where('_id', $taskId)->exists()) {
            throw new DomainException('La tarea indicada no existe en este proyecto.');
        }

        return [
            'title' => $text('title'),
            'description' => $text('description'),
            'priority' => $priority->value,
            'owner' => $text('owner'),
            'task_id' => $taskId === '' ? null : $taskId,
        ];
    }

    /**
     * @return array{action: string, at: string, by_name: string, note: string|null}
     */
    private function entry(string $action, User $actor, ?string $note): array
    {
        return ['action' => $action, 'at' => CarbonImmutable::now('UTC')->toIso8601String(), 'by_name' => $actor->name, 'note' => $note];
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Incident $incident): array
    {
        return [
            'incident_id' => (string) $incident->getKey(),
            'title' => $incident->title,
            'description' => $incident->description,
            'priority' => $incident->priority->value,
            'owner' => $incident->owner,
            'task_id' => $incident->task_id,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, Incident $incident, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'incident',
            entityId: (string) $incident->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $incident->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
