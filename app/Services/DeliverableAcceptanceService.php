<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Presentación de entregables al cliente y registro de su aceptación o rechazo (spec 007, US4).
 * Cada entregable es un elemento de alcance de la línea base congelada.
 */
final class DeliverableAcceptanceService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ExecutionGuard $guard,
        private readonly BaselineService $baseline,
        private readonly ExecutionDeliverableSync $deliverableSync,
        private readonly ClosureDeliverableSync $closureSync,
    ) {}

    /**
     * Entregables del proyecto; los materializa desde la línea base si la fase lo permite.
     *
     * @return list<ProjectDeliverable>
     */
    public function list(Project $project): array
    {
        if ($project->isActive() && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre], true)) {
            $this->ensureForProject($project);
        }

        return ProjectDeliverable::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->orderBy('_id')->get()->all();
    }

    /** Crea, de forma idempotente, un entregable por elemento de alcance de la línea base. */
    public function ensureForProject(Project $project): void
    {
        $projectId = (string) $project->getKey();
        $existing = ProjectDeliverable::query()->where('project_id', $projectId)->pluck('scope_item_id')->all();
        $quality = $this->baseline->quality($project);

        foreach ($this->baseline->scopeItems($project) as $item) {
            $scopeId = (string) ($item['id'] ?? '');
            if ($scopeId === '' || in_array($scopeId, $existing, true)) {
                continue;
            }

            $name = (string) ($item['name'] ?? '');
            try {
                ProjectDeliverable::query()->create([
                    'project_id' => $projectId,
                    'scope_item_id' => $scopeId,
                    'code' => $item['code'] ?? null,
                    'name' => $name,
                    'acceptance_criteria' => array_values(array_filter($quality, fn (array $criterion): bool => $this->same((string) ($criterion['deliverable'] ?? ''), $name))),
                    'status' => DeliverableAcceptanceStatus::EnTrabajo->value,
                    'decisions' => [],
                ]);
            } catch (BulkWriteException) {
                // Otra petición lo creó primero: el índice único garantiza que no se duplique.
            }
        }
    }

    /**
     * Criterios de calidad cuyo entregable no coincide con ningún elemento de alcance.
     *
     * @return list<array<string, mixed>>
     */
    public function unmatchedCriteria(Project $project): array
    {
        $names = array_map(static fn (array $item): string => (string) ($item['name'] ?? ''), $this->baseline->scopeItems($project));

        return array_values(array_filter(
            $this->baseline->quality($project),
            fn (array $criterion): bool => ! array_filter($names, fn (string $name): bool => $this->same((string) ($criterion['deliverable'] ?? ''), $name)),
        ));
    }

    public function present(User $actor, Project $project, ProjectDeliverable $deliverable, ?string $ipAddress = null): ProjectDeliverable
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $deliverable);

        if ($deliverable->status !== DeliverableAcceptanceStatus::EnTrabajo) {
            throw new DomainException('Solo se puede presentar un entregable que está en trabajo.');
        }

        return $this->transition($actor, $project, $deliverable, DeliverableAcceptanceStatus::Presentado, 'presentado', null, null, 'project_deliverable.presented', $ipAddress);
    }

    public function decide(User $actor, Project $project, ProjectDeliverable $deliverable, string $decision, string $decidedBy, ?string $note = null, ?string $ipAddress = null): ProjectDeliverable
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $deliverable);

        if ($deliverable->status !== DeliverableAcceptanceStatus::Presentado) {
            throw new DomainException('Solo se puede decidir sobre un entregable presentado.');
        }

        if (! in_array($decision, ['aceptado', 'rechazado'], true)) {
            throw new DomainException('La decisión del cliente debe ser aceptado o rechazado.');
        }

        $decidedBy = trim($decidedBy);
        if ($decidedBy === '') {
            throw new DomainException('Indica quién decidió en nombre del cliente.');
        }

        $note = $note !== null && trim($note) !== '' ? trim($note) : null;
        if ($decision === 'rechazado' && $note === null) {
            throw new DomainException('Indica el motivo del rechazo.');
        }

        return $decision === 'aceptado'
            ? $this->transition($actor, $project, $deliverable, DeliverableAcceptanceStatus::Aceptado, 'aceptado', $decidedBy, $note, 'project_deliverable.accepted', $ipAddress)
            : $this->transition($actor, $project, $deliverable, DeliverableAcceptanceStatus::EnTrabajo, 'rechazado', $decidedBy, $note, 'project_deliverable.rejected', $ipAddress);
    }

    public function reopen(User $actor, Project $project, ProjectDeliverable $deliverable, string $note, ?string $ipAddress = null): ProjectDeliverable
    {
        $this->guard->assertWritableThroughClosure($project);
        $this->assertBelongs($project, $deliverable);

        if ($deliverable->status !== DeliverableAcceptanceStatus::Aceptado) {
            throw new DomainException('Solo se puede reabrir un entregable aceptado.');
        }

        $note = trim($note);
        if ($note === '') {
            throw new DomainException('Indica el motivo de la reapertura.');
        }

        return $this->transition($actor, $project, $deliverable, DeliverableAcceptanceStatus::EnTrabajo, 'reabierto', null, $note, 'project_deliverable.reopened', $ipAddress);
    }

    private function transition(
        User $actor,
        Project $project,
        ProjectDeliverable $deliverable,
        DeliverableAcceptanceStatus $status,
        string $type,
        ?string $decidedBy,
        ?string $note,
        string $action,
        ?string $ipAddress,
    ): ProjectDeliverable {
        $previous = $deliverable->status;
        $decision = [
            'type' => $type,
            'at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'by' => (string) $actor->getKey(),
            'by_name' => $actor->name,
            'decided_by_client' => $decidedBy,
            'note' => $note,
        ];

        $deliverable->update(['status' => $status->value, 'decisions' => [...$deliverable->decisions, $decision]]);

        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'project_deliverable',
            entityId: (string) $deliverable->getKey(),
            oldValues: ['status' => $previous->value],
            newValues: [
                'project_id' => $deliverable->project_id,
                'name' => $deliverable->name,
                'status' => $status->value,
                'decided_by_client' => $decidedBy,
                'note' => $note,
            ],
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'ejecucion', $ipAddress);
        $this->closureSync->recalculate($project, $actor, 'entregable', $ipAddress);

        return $deliverable;
    }

    private function assertBelongs(Project $project, ProjectDeliverable $deliverable): void
    {
        if ($deliverable->project_id !== (string) $project->getKey()) {
            throw new DomainException('El entregable no pertenece a este proyecto.');
        }
    }

    private function same(string $a, string $b): bool
    {
        return mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }
}
