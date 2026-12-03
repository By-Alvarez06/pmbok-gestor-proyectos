<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\CharterDecisionType;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use Carbon\CarbonInterface;

/**
 * Congela acta e interesados al aprobarse el paso de Inicio a Planificación (FR-020). Sin datos de contacto.
 */
final class InitiationSnapshot implements PhaseSnapshotContributor
{
    public function phase(): ProjectPhase
    {
        return ProjectPhase::Inicio;
    }

    public function snapshot(Project $project): array
    {
        $projectId = (string) $project->getKey();
        $charter = ProjectCharter::query()->where('project_id', $projectId)->first();

        return [
            'charter' => $charter instanceof ProjectCharter ? $this->charter($charter) : null,
            'stakeholders' => Stakeholder::query()
                ->where('project_id', $projectId)
                ->orderBy('name')
                ->get()
                ->map(static fn (Stakeholder $stakeholder): array => [
                    'name' => $stakeholder->name,
                    'role' => $stakeholder->role,
                    'organization' => $stakeholder->organization,
                    'power' => $stakeholder->power->value,
                    'interest' => $stakeholder->interest->value,
                    'quadrant' => $stakeholder->quadrant()->value,
                    'engagement_strategy' => $stakeholder->engagement_strategy,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function charter(ProjectCharter $charter): array
    {
        $content = [];
        foreach (ProjectCharter::CONTENT_FIELDS as $field) {
            $value = $charter->getAttribute($field);
            $content[$field] = $value instanceof CarbonInterface ? $value->format('Y-m-d') : $value;
        }

        return [
            ...$content,
            'status' => $charter->status->value,
            'version' => $charter->version,
            'approved_at' => $charter->approved_at?->toIso8601String(),
            'approval' => $charter->latestDecision(CharterDecisionType::Aprobada),
        ];
    }
}
