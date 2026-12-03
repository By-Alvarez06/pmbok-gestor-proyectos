<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\PlanSection;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectPlan;

/**
 * Congela las líneas base (alcance, cronograma, costo) y el resto del plan al aprobarse el paso a Ejecución.
 */
final class PlanningSnapshot implements PhaseSnapshotContributor
{
    public function phase(): ProjectPhase
    {
        return ProjectPhase::Planificacion;
    }

    public function snapshot(Project $project): array
    {
        $plan = ProjectPlan::query()->where('project_id', (string) $project->getKey())->first();
        if (! $plan instanceof ProjectPlan) {
            return ['baseline' => null, 'plan' => null];
        }

        return [
            'baseline' => [
                'approach' => $plan->approach?->value,
                'approach_rationale' => $plan->approach_rationale,
                'scope' => $plan->items(PlanSection::Alcance),
                'schedule' => $plan->items(PlanSection::Cronograma),
                'cost' => ['items' => $plan->items(PlanSection::Presupuesto), 'total' => $plan->budgetTotal()],
                'frozen_version' => $plan->version,
            ],
            'plan' => [
                'team' => $plan->items(PlanSection::Equipo),
                'raci' => $plan->items(PlanSection::Raci),
                'risks' => $plan->items(PlanSection::Riesgos),
                'communications' => $plan->items(PlanSection::Comunicaciones),
                'quality' => $plan->items(PlanSection::Calidad),
            ],
        ];
    }
}
