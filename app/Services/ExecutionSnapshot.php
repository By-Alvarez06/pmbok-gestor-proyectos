<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectDeliverable;

/**
 * Congela el resumen de la ejecución al aprobarse el paso a Seguimiento y control (spec 007, FR-009).
 */
final class ExecutionSnapshot implements PhaseSnapshotContributor
{
    public function __construct(private readonly ExecutionMetricsService $metrics) {}

    public function phase(): ProjectPhase
    {
        return ProjectPhase::Ejecucion;
    }

    public function snapshot(Project $project): array
    {
        $id = (string) $project->getKey();
        $counts = $this->metrics->taskCounts($project);
        $totals = $this->metrics->totals($project);
        $incidents = Incident::query()->where('project_id', $id)->get(['status', 'priority']);
        $open = $incidents->filter(static fn (Incident $incident): bool => $incident->status === IncidentStatus::Abierto);

        return [
            'tasks' => [
                'total' => array_sum($counts),
                'by_status' => $counts,
                'progress_weighted' => $this->metrics->weightedProgress($project),
            ],
            'work' => ['hours_total' => $totals['hours'], 'cost_total' => $totals['cost']],
            'incidents' => [
                'total' => $incidents->count(),
                'open' => $open->count(),
                'critical_open' => $open->filter(static fn (Incident $incident): bool => $incident->priority === IncidentPriority::Critica)->count(),
            ],
            'deliverables' => ProjectDeliverable::query()->where('project_id', $id)->orderBy('created_at')->orderBy('_id')->get()
                ->map(static fn (ProjectDeliverable $deliverable): array => [
                    'scope_item_id' => $deliverable->scope_item_id,
                    'code' => $deliverable->code,
                    'name' => $deliverable->name,
                    'status' => $deliverable->status->value,
                ])->all(),
        ];
    }
}
