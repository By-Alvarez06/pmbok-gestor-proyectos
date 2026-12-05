<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ClosureReport;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Guarda y audita el informe final de cierre; se puede regenerar hasta pedir el cierre (spec 009, FR-004).
 */
final class ClosureReportService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ClosureGuard $guard,
        private readonly ClosureReportBuilder $builder,
        private readonly ClosureDeliverableSync $deliverableSync,
    ) {}

    public function current(Project $project): ?ClosureReport
    {
        return ClosureReport::query()->where('project_id', (string) $project->getKey())->first();
    }

    public function generate(User $actor, Project $project, ?string $ipAddress = null): ClosureReport
    {
        $this->guard->assertWritable($project);

        $now = CarbonImmutable::now('UTC');
        $sections = $this->builder->build($project, $now);
        $attributes = [
            'generated_at' => $now->toIso8601String(),
            'generated_by' => (string) $actor->getKey(),
            'generated_by_name' => $actor->name,
            ...$sections,
        ];

        $existing = $this->current($project);
        $before = $existing instanceof ClosureReport ? $this->snapshot($existing) : null;

        if ($existing instanceof ClosureReport) {
            $existing->update([...$attributes, 'generation' => $existing->generation + 1]);
            $report = $existing->refresh();
        } else {
            try {
                $report = ClosureReport::query()->create(['project_id' => (string) $project->getKey(), 'generation' => 1, ...$attributes]);
            } catch (BulkWriteException) {
                throw new DomainException('Otra generación del informe está en curso; vuelve a intentarlo.');
            }
        }

        $this->auditService->record(
            actor: $actor,
            action: 'closure_report.generated',
            entityType: 'closure_report',
            entityId: (string) $report->getKey(),
            oldValues: $before,
            newValues: $this->snapshot($report),
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'informe_final', $ipAddress);

        return $report;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ClosureReport $report): array
    {
        return [
            'project_id' => $report->project_id,
            'generation' => $report->generation,
            'generated_at' => $report->generated_at,
            'baseline_version' => $report->baseline_version,
            'scope' => $report->scope,
            'schedule' => $report->schedule,
            'cost' => $report->cost,
            'quality' => $report->quality,
            'versions' => $report->versions,
        ];
    }
}
