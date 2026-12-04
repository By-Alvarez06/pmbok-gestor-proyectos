<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;

/**
 * Mediciones de valor ganado guardadas por el gerente (spec 008, US1).
 */
final class PerformanceMeasurementService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ControlGuard $guard,
        private readonly EarnedValueService $earnedValue,
        private readonly ControlDeliverableSync $deliverableSync,
    ) {}

    /**
     * Mediciones del proyecto, de la fecha de corte más reciente a la más antigua.
     *
     * @return list<PerformanceMeasurement>
     */
    public function list(Project $project): array
    {
        return PerformanceMeasurement::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('cutoff_date')
            ->orderByDesc('_id')
            ->get()
            ->all();
    }

    public function latest(Project $project): ?PerformanceMeasurement
    {
        return $this->list($project)[0] ?? null;
    }

    public function record(User $actor, Project $project, CarbonInterface $cutoff, ?string $ipAddress = null): PerformanceMeasurement
    {
        $this->guard->assertWritable($project);

        $day = CarbonImmutable::parse($cutoff->format('Y-m-d'));
        if ($day->greaterThan(CarbonImmutable::today())) {
            throw new DomainException('La fecha de corte no puede ser futura.');
        }

        $values = $this->earnedValue->measure($project, $day);
        if ($values === null) {
            throw new DomainException('El proyecto no tiene línea base congelada: no se puede medir el valor ganado.');
        }

        $measurement = PerformanceMeasurement::query()->create([
            'project_id' => (string) $project->getKey(),
            'cutoff_date' => $day->format('Y-m-d'),
            ...$values,
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'performance_measurement.recorded',
            entityType: 'performance_measurement',
            entityId: (string) $measurement->getKey(),
            newValues: ['project_id' => (string) $project->getKey(), 'cutoff_date' => $measurement->cutoff_date, ...$values],
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'medicion', $ipAddress);

        return $measurement;
    }
}
