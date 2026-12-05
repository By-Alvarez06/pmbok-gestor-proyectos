<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Calcula, sin escribir nada, las secciones del informe final frente a las líneas base (spec 009, FR-003).
 * Solo depende de servicios de lectura: no usa el motor de fases.
 */
final class ClosureReportBuilder
{
    public function __construct(
        private readonly BaselineService $baseline,
        private readonly ExecutionMetricsService $metrics,
        private readonly EarnedValueService $earnedValue,
    ) {}

    /**
     * @return array{
     *     baseline_version: int|null,
     *     scope: array{planned: int, delivered: int, items: list<array<string, mixed>>, removed: list<array{id: string, name: string}>},
     *     schedule: array<string, mixed>|null,
     *     cost: array<string, mixed>|null,
     *     quality: list<array<string, string>>,
     *     versions: list<array<string, mixed>>
     * }
     */
    public function build(Project $project, CarbonInterface $today): array
    {
        $current = $this->baseline->current($project);
        if ($current === null) {
            return [
                'baseline_version' => null,
                'scope' => ['planned' => 0, 'delivered' => 0, 'items' => [], 'removed' => []],
                'schedule' => null,
                'cost' => null,
                'quality' => [],
                'versions' => [],
            ];
        }

        $deliverables = $this->deliverablesByScope($project);

        return [
            'baseline_version' => (int) ($current['version'] ?? 1),
            'scope' => $this->scope($project, $deliverables),
            'schedule' => $this->schedule($project),
            'cost' => $this->cost($project, $today),
            'quality' => $this->quality($project, $deliverables),
            'versions' => array_map(static fn (array $version): array => [
                'number' => $version['number'],
                'source' => $version['source'],
                'change_request_id' => $version['change_request_id'],
                'at' => $version['created_at'],
            ], $this->baseline->versions($project)),
        ];
    }

    /**
     * @return array<string, ProjectDeliverable>
     */
    private function deliverablesByScope(Project $project): array
    {
        $byScope = [];
        foreach (ProjectDeliverable::query()->where('project_id', (string) $project->getKey())->get() as $deliverable) {
            $byScope[$deliverable->scope_item_id] = $deliverable;
        }

        return $byScope;
    }

    /**
     * @param  array<string, ProjectDeliverable>  $deliverables
     * @return array{planned: int, delivered: int, items: list<array<string, mixed>>, removed: list<array{id: string, name: string}>}
     */
    private function scope(Project $project, array $deliverables): array
    {
        $initial = $this->baseline->version($project, 1);
        $initialItems = is_array($initial) && is_array($initial['scope'] ?? null) ? array_filter($initial['scope'], 'is_array') : [];
        $initialIds = array_map(static fn (array $item): string => (string) ($item['id'] ?? ''), $initialItems);

        $items = [];
        $currentIds = [];
        $delivered = 0;
        foreach ($this->baseline->scopeItems($project) as $item) {
            $id = (string) ($item['id'] ?? '');
            $currentIds[] = $id;
            $deliverable = $deliverables[$id] ?? null;
            $accepted = $deliverable instanceof ProjectDeliverable && $deliverable->status === DeliverableAcceptanceStatus::Aceptado;
            $delivered += $accepted ? 1 : 0;

            $items[] = [
                'id' => $id,
                'code' => isset($item['code']) ? (string) $item['code'] : null,
                'name' => (string) ($item['name'] ?? ''),
                'accepted' => $accepted,
                'change' => in_array($id, $initialIds, true) ? null : 'agregado',
            ];
        }

        $removed = [];
        foreach ($initialItems as $item) {
            $id = (string) ($item['id'] ?? '');
            if (! in_array($id, $currentIds, true)) {
                $removed[] = ['id' => $id, 'name' => (string) ($item['name'] ?? '')];
            }
        }

        return ['planned' => count($items), 'delivered' => $delivered, 'items' => $items, 'removed' => $removed];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function schedule(Project $project): ?array
    {
        $plannedStart = null;
        $plannedEnd = null;
        foreach ($this->baseline->activities($project) as $activity) {
            $start = $this->date($activity['start_date'] ?? null);
            $end = $this->date($activity['end_date'] ?? null) ?? $start;
            if ($start === null || $end === null) {
                continue;
            }

            $plannedStart = $plannedStart === null || $start < $plannedStart ? $start : $plannedStart;
            $plannedEnd = $plannedEnd === null || $end > $plannedEnd ? $end : $plannedEnd;
        }

        $actualStart = null;
        $actualEnd = null;
        foreach (ProjectTask::query()->where('project_id', (string) $project->getKey())->get() as $task) {
            $start = $this->date($task->start_date);
            $end = $this->date($task->end_date) ?? $start;
            if ($start === null || $end === null) {
                continue;
            }

            $actualStart = $actualStart === null || $start < $actualStart ? $start : $actualStart;
            $actualEnd = $actualEnd === null || $end > $actualEnd ? $end : $actualEnd;
        }

        if ($plannedStart === null || $plannedEnd === null || $actualStart === null || $actualEnd === null) {
            return null;
        }

        return [
            'planned_start' => $plannedStart->format('Y-m-d'),
            'planned_end' => $plannedEnd->format('Y-m-d'),
            'actual_start' => $actualStart->format('Y-m-d'),
            'actual_end' => $actualEnd->format('Y-m-d'),
            'variance_days' => (int) $plannedEnd->diffInDays($actualEnd, false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cost(Project $project, CarbonInterface $today): array
    {
        $initial = $this->baseline->version($project, 1);
        $originalCost = is_array($initial) && is_array($initial['cost'] ?? null) ? $initial['cost'] : [];
        $current = $this->baseline->costTotal($project);
        $actual = $this->metrics->totals($project)['cost'];
        $measure = $this->earnedValue->measure($project, $today);

        return [
            'original_budget' => round((float) ($originalCost['total'] ?? 0), 2),
            'current_budget' => round($current, 2),
            'actual_cost' => round($actual, 2),
            'variance' => round($current - $actual, 2),
            'cpi' => $measure['cpi'] ?? null,
        ];
    }

    /**
     * @param  array<string, ProjectDeliverable>  $deliverables
     * @return list<array<string, string>>
     */
    private function quality(Project $project, array $deliverables): array
    {
        $idsByName = [];
        foreach ($this->baseline->scopeItems($project) as $item) {
            $idsByName[mb_strtolower(trim((string) ($item['name'] ?? '')))] = (string) ($item['id'] ?? '');
        }

        $rows = [];
        foreach ($this->baseline->quality($project) as $criterion) {
            $name = (string) ($criterion['deliverable'] ?? '');
            $scopeId = $idsByName[mb_strtolower(trim($name))] ?? null;
            $deliverable = $scopeId !== null ? ($deliverables[$scopeId] ?? null) : null;

            $result = match (true) {
                $scopeId === null => 'sin_entregable',
                $deliverable instanceof ProjectDeliverable && $deliverable->status === DeliverableAcceptanceStatus::Aceptado => 'cumplido',
                default => 'no_cumplido',
            };

            $rows[] = [
                'deliverable' => $name,
                'criterion' => (string) ($criterion['criterion'] ?? ''),
                'acceptance_criteria' => (string) ($criterion['acceptance_criteria'] ?? ''),
                'result' => $result,
            ];
        }

        return $rows;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: null;
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
