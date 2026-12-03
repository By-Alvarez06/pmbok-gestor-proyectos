<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;

/**
 * Mantiene los entregables de Planificación alineados con el plan real (spec 006, FR-011).
 */
final class PlanningDeliverableSync
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function recalculate(Project $project, ?User $actor, string $source, ?string $ipAddress = null): void
    {
        if ($project->current_phase !== ProjectPhase::Planificacion || $project->isArchived()) {
            return;
        }

        $plan = ProjectPlan::query()->where('project_id', (string) $project->getKey())->first();

        foreach (($plan ?? new ProjectPlan)->completeness() as $code => $state) {
            $this->phaseEngine->syncManagedDeliverable($project, $code, $state['done'], $actor, $state['note'], $source, $ipAddress);
        }
    }
}
