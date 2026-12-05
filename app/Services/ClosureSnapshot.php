<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\ProjectPhase;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;

/**
 * Congela el informe final, las lecciones consolidadas y el resumen general al aprobarse el cierre (spec 009, FR-009).
 */
final class ClosureSnapshot implements PhaseSnapshotContributor
{
    // Solo consulta modelos: el motor de fases recibe este contribuyente y un servicio que lo use crearía un ciclo.
    public function phase(): ProjectPhase
    {
        return ProjectPhase::Cierre;
    }

    public function snapshot(Project $project): array
    {
        $id = (string) $project->getKey();
        $report = ClosureReport::query()->where('project_id', $id)->first();
        $consolidation = LessonConsolidation::query()->where('project_id', $id)->first();

        return [
            'report' => $report instanceof ClosureReport ? [
                'generation' => $report->generation,
                'generated_at' => $report->generated_at,
                'generated_by_name' => $report->generated_by_name,
                'baseline_version' => $report->baseline_version,
                'scope' => $report->scope,
                'schedule' => $report->schedule,
                'cost' => $report->cost,
                'quality' => $report->quality,
                'versions' => $report->versions,
            ] : null,
            'lessons' => LessonLearned::query()->where('project_id', $id)->orderBy('_id')->get()
                ->map(static fn (LessonLearned $lesson): array => [
                    'title' => $lesson->title,
                    'description' => $lesson->description,
                    'category' => $lesson->category->value,
                    'domain' => $lesson->domain,
                    'shared' => $lesson->shared,
                    'author' => $lesson->created_by_name,
                ])->all(),
            'summary' => $consolidation instanceof LessonConsolidation ? [
                'text' => $consolidation->summary,
                'confirmed_by_name' => $consolidation->confirmed_by_name,
                'confirmed_at' => $consolidation->confirmed_at,
                'lessons_count' => $consolidation->lessons_count,
            ] : null,
        ];
    }
}
