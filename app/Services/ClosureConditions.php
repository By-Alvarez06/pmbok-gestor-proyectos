<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\RiskTrackingStatus;
use App\Models\ChangeRequest;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\RiskTracking;
use Carbon\CarbonInterface;

/**
 * Condiciones para cerrar un proyecto (spec 009). Solo consulta modelos y `BaselineService`:
 * no depende del motor de fases para no crear ciclos de dependencias.
 */
final class ClosureConditions
{
    public function __construct(private readonly BaselineService $baseline) {}

    /**
     * @return array{
     *     deliverables: array{met: bool, pending: list<array{name: string, status: string}>},
     *     changes: array{met: bool, pending: list<array{title: string}>},
     *     report: array{met: bool},
     *     lessons: array{met: bool, count: int, confirmed: bool},
     *     risks: array{warning: list<array{description: string, status: string}>},
     *     blocking_met: bool
     * }
     */
    public function evaluate(Project $project): array
    {
        $id = (string) $project->getKey();

        $pendingDeliverables = $this->pendingDeliverables($project);
        $pendingChanges = ChangeRequest::query()->where('project_id', $id)
            ->where('status', ChangeRequestStatus::Pendiente->value)
            ->orderBy('_id')->get()
            ->map(static fn (ChangeRequest $change): array => ['title' => $change->title])
            ->values()->all();

        $report = ClosureReport::query()->where('project_id', $id)->exists();
        $lessonsCount = LessonLearned::query()->where('project_id', $id)->count();
        $confirmed = $this->consolidationIsValid($project);

        $open = [RiskTrackingStatus::Identificado, RiskTrackingStatus::Vigilado, RiskTrackingStatus::Materializado];
        $warning = RiskTracking::query()->where('project_id', $id)
            ->whereIn('status', array_map(static fn (RiskTrackingStatus $status): string => $status->value, $open))
            ->orderBy('_id')->get()
            ->map(static fn (RiskTracking $risk): array => ['description' => $risk->description, 'status' => $risk->status->label()])
            ->values()->all();

        $deliverablesMet = $pendingDeliverables === [];
        $changesMet = $pendingChanges === [];
        $lessonsMet = $lessonsCount >= 1 && $confirmed;

        return [
            'deliverables' => ['met' => $deliverablesMet, 'pending' => $pendingDeliverables],
            'changes' => ['met' => $changesMet, 'pending' => $pendingChanges],
            'report' => ['met' => $report],
            'lessons' => ['met' => $lessonsMet, 'count' => $lessonsCount, 'confirmed' => $confirmed],
            'risks' => ['warning' => $warning],
            'blocking_met' => $deliverablesMet && $changesMet && $report && $lessonsMet,
        ];
    }

    /** La consolidación es válida solo si la huella de las lecciones no cambió desde que se confirmó. */
    public function consolidationIsValid(Project $project): bool
    {
        $consolidation = LessonConsolidation::query()->where('project_id', (string) $project->getKey())->first();

        return $consolidation instanceof LessonConsolidation
            && hash_equals($consolidation->fingerprint, $this->fingerprint($project));
    }

    /** Huella SHA-256 de las lecciones del proyecto (ids, última modificación y marca de compartida). */
    public function fingerprint(Project $project): string
    {
        $lines = [];
        foreach (LessonLearned::query()->where('project_id', (string) $project->getKey())->get() as $lesson) {
            $updated = $lesson->getAttribute('updated_at');
            $lines[] = $lesson->getKey().'|'.($updated instanceof CarbonInterface ? $updated->format('Y-m-d\TH:i:s.u') : '').'|'.($lesson->shared ? '1' : '0');
        }

        sort($lines);

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * Elementos de alcance de la línea base vigente cuyo entregable no está aceptado.
     *
     * @return list<array{name: string, status: string}>
     */
    private function pendingDeliverables(Project $project): array
    {
        $byScope = [];
        foreach (ProjectDeliverable::query()->where('project_id', (string) $project->getKey())->get() as $deliverable) {
            $byScope[$deliverable->scope_item_id] = $deliverable;
        }

        $pending = [];
        foreach ($this->baseline->scopeItems($project) as $item) {
            $deliverable = $byScope[(string) ($item['id'] ?? '')] ?? null;
            if ($deliverable instanceof ProjectDeliverable && $deliverable->status === DeliverableAcceptanceStatus::Aceptado) {
                continue;
            }

            $pending[] = [
                'name' => (string) ($item['name'] ?? ''),
                'status' => $deliverable instanceof ProjectDeliverable ? $deliverable->status->label() : 'Sin entregable',
            ];
        }

        return $pending;
    }
}
