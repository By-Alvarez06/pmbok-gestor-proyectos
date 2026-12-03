<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use DomainException;

/**
 * Lógica de negocio PMO para alta, edición maestra y reasignación de gerente en proyectos.
 */
final class ProjectPortfolioService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     manager_id: string,
     *     summary?: ?string,
     *     planned_start_date?: ?string,
     *     planned_budget?: float|int|string|null
     * }  $data
     */
    public function create(User $actor, array $data, ?string $ipAddress = null): Project
    {
        $manager = $this->resolveActiveManager($data['manager_id']);

        $project = Project::query()->create([
            'code' => mb_strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'manager_id' => (string) $manager->getKey(),
            'status' => ProjectStatus::Activo->value,
            'current_phase' => ProjectPhase::Inicio->value,
            'summary' => isset($data['summary']) && trim($data['summary']) !== '' ? trim($data['summary']) : null,
            'planned_start_date' => isset($data['planned_start_date']) && $data['planned_start_date'] !== '' ? $data['planned_start_date'] : null,
            'planned_budget' => isset($data['planned_budget']) && $data['planned_budget'] !== '' ? (float) $data['planned_budget'] : null,
            'deliverable_states' => [],
            'closed_phase_snapshots' => [],
            'closed_at' => null,
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'project.created',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            oldValues: null,
            newValues: [
                'code' => $project->code,
                'name' => $project->name,
                'manager_id' => $project->manager_id,
                'manager_name' => $manager->name,
                'current_phase' => $project->current_phase->value,
                'status' => $project->status->value,
            ],
            ipAddress: $ipAddress,
        );

        return $project;
    }

    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     manager_id: string,
     *     summary?: ?string,
     *     planned_start_date?: ?string,
     *     planned_budget?: float|int|string|null
     * }  $data
     */
    public function update(User $actor, Project $project, array $data, ?string $ipAddress = null): Project
    {
        if ($project->isArchived()) {
            throw new DomainException('No se puede modificar un proyecto archivado.');
        }

        $previousManagerId = $project->manager_id;
        $previousManagerName = $project->manager->name ?? null;
        $newManager = $this->resolveActiveManager($data['manager_id']);

        $previousAttributes = [
            'code' => $project->code,
            'name' => $project->name,
            'summary' => $project->summary,
            'planned_start_date' => $project->planned_start_date?->format('Y-m-d'),
            'planned_budget' => $project->planned_budget,
        ];

        $newCode = mb_strtoupper(trim($data['code']));
        $newName = trim($data['name']);
        $newSummary = isset($data['summary']) && trim($data['summary']) !== '' ? trim($data['summary']) : null;
        $newPlannedStartDate = isset($data['planned_start_date']) && $data['planned_start_date'] !== '' ? $data['planned_start_date'] : null;
        $newPlannedBudget = isset($data['planned_budget']) && $data['planned_budget'] !== '' ? (float) $data['planned_budget'] : null;

        $project->update([
            'code' => $newCode,
            'name' => $newName,
            'manager_id' => (string) $newManager->getKey(),
            'summary' => $newSummary,
            'planned_start_date' => $newPlannedStartDate,
            'planned_budget' => $newPlannedBudget,
        ]);

        $newAttributes = [
            'code' => $newCode,
            'name' => $newName,
            'summary' => $newSummary,
            'planned_start_date' => $newPlannedStartDate,
            'planned_budget' => $newPlannedBudget,
        ];

        $oldDiff = [];
        $newDiff = [];
        foreach ($newAttributes as $field => $value) {
            if ($previousAttributes[$field] !== $value) {
                $oldDiff[$field] = $previousAttributes[$field];
                $newDiff[$field] = $value;
            }
        }

        if ($oldDiff !== []) {
            $this->auditService->record(
                actor: $actor,
                action: 'project.updated',
                entityType: 'project',
                entityId: (string) $project->getKey(),
                oldValues: $oldDiff,
                newValues: $newDiff,
                ipAddress: $ipAddress,
            );
        }

        if ($previousManagerId !== (string) $newManager->getKey()) {
            $this->auditService->record(
                actor: $actor,
                action: 'project.manager_reassigned',
                entityType: 'project',
                entityId: (string) $project->getKey(),
                oldValues: [
                    'manager_id' => $previousManagerId,
                    'manager_name' => $previousManagerName,
                ],
                newValues: [
                    'manager_id' => (string) $newManager->getKey(),
                    'manager_name' => $newManager->name,
                ],
                ipAddress: $ipAddress,
            );
        }

        return $project;
    }

    private function resolveActiveManager(string $managerId): User
    {
        $manager = User::query()->find(trim($managerId));

        if (! $manager instanceof User || ! $manager->isActive() || ! $manager->isAdministrador()) {
            throw new DomainException('El gerente asignado debe ser un usuario activo con rol Administrador.');
        }

        return $manager;
    }
}
