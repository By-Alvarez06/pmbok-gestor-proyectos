<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\RiskTracking;

/**
 * Congela el resumen del seguimiento y control al aprobarse el paso a Cierre (spec 008, FR-011).
 */
final class ControlSnapshot implements PhaseSnapshotContributor
{
    // No depender de servicios que usen PhaseEngineService: el motor recibe este contribuyente y se crearía un ciclo.
    public function __construct(private readonly BaselineService $baseline) {}

    public function phase(): ProjectPhase
    {
        return ProjectPhase::SeguimientoControl;
    }

    public function snapshot(Project $project): array
    {
        $id = (string) $project->getKey();
        $latest = PerformanceMeasurement::query()
            ->where('project_id', $id)
            ->orderByDesc('cutoff_date')
            ->orderByDesc('_id')
            ->first();

        return [
            'measurement' => $latest instanceof PerformanceMeasurement ? $this->measurement($latest) : null,
            'baseline_versions' => array_map(static fn (array $version): array => [
                'number' => $version['number'],
                'source' => $version['source'],
                'change_request_id' => $version['change_request_id'],
                'at' => $version['created_at'],
            ], $this->baseline->versions($project)),
            'change_requests' => ChangeRequest::query()->where('project_id', $id)->orderBy('_id')->get()
                ->map(static fn (ChangeRequest $change): array => [
                    'id' => (string) $change->getKey(),
                    'type' => $change->type->value,
                    'title' => $change->title,
                    'status' => $change->status->value,
                    'decided_at' => $change->decision['at'] ?? null,
                ])->all(),
            'risks' => RiskTracking::query()->where('project_id', $id)->orderBy('_id')->get()
                ->map(static fn (RiskTracking $risk): array => ['source' => $risk->source, 'description' => $risk->description, 'status' => $risk->status->value])->all(),
            'lessons' => LessonLearned::query()->where('project_id', $id)->orderBy('_id')->get()
                ->map(static fn (LessonLearned $lesson): array => ['title' => $lesson->title, 'category' => $lesson->category->value])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function measurement(PerformanceMeasurement $measurement): array
    {
        return [
            'cutoff_date' => $measurement->cutoff_date,
            'baseline_version' => $measurement->baseline_version,
            'bac' => $measurement->bac, 'pv' => $measurement->pv, 'ev' => $measurement->ev, 'ac' => $measurement->ac,
            'cpi' => $measurement->cpi, 'spi' => $measurement->spi, 'eac' => $measurement->eac,
            'cpi_status' => $measurement->cpi_status, 'spi_status' => $measurement->spi_status,
        ];
    }
}
