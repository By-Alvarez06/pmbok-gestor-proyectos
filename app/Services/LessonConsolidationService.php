<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Confirma la consolidación de lecciones aprendidas del cierre (spec 009, FR-005 y FR-006).
 */
final class LessonConsolidationService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ClosureGuard $guard,
        private readonly ClosureConditions $conditions,
        private readonly ClosureDeliverableSync $deliverableSync,
    ) {}

    public function current(Project $project): ?LessonConsolidation
    {
        return LessonConsolidation::query()->where('project_id', (string) $project->getKey())->first();
    }

    /** Válida solo si las lecciones no cambiaron desde que se confirmó. */
    public function isValid(Project $project): bool
    {
        return $this->conditions->consolidationIsValid($project);
    }

    public function confirm(User $actor, Project $project, string $summary, ?string $ipAddress = null): LessonConsolidation
    {
        $this->guard->assertWritable($project);

        $summary = trim($summary);
        $count = LessonLearned::query()->where('project_id', (string) $project->getKey())->count();
        if ($count < 1) {
            throw new DomainException('Registra al menos una lección aprendida antes de confirmar la consolidación.');
        }

        if ($summary === '') {
            throw new DomainException('Indica el resumen general de lo aprendido.');
        }

        $attributes = [
            'summary' => $summary,
            'fingerprint' => $this->conditions->fingerprint($project),
            'lessons_count' => $count,
            'confirmed_by' => (string) $actor->getKey(),
            'confirmed_by_name' => $actor->name,
            'confirmed_at' => CarbonImmutable::now('UTC')->toIso8601String(),
        ];

        $existing = $this->current($project);
        $before = $existing instanceof LessonConsolidation ? $this->snapshot($existing) : null;

        if ($existing instanceof LessonConsolidation) {
            $existing->update($attributes);
            $consolidation = $existing->refresh();
        } else {
            try {
                $consolidation = LessonConsolidation::query()->create(['project_id' => (string) $project->getKey(), ...$attributes]);
            } catch (BulkWriteException) {
                throw new DomainException('Otra confirmación está en curso; vuelve a intentarlo.');
            }
        }

        $this->auditService->record(
            actor: $actor,
            action: 'lesson_consolidation.confirmed',
            entityType: 'lesson_consolidation',
            entityId: (string) $consolidation->getKey(),
            oldValues: $before,
            newValues: $this->snapshot($consolidation),
            ipAddress: $ipAddress,
        );

        $this->deliverableSync->recalculate($project, $actor, 'consolidacion_lecciones', $ipAddress);

        return $consolidation;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(LessonConsolidation $consolidation): array
    {
        return [
            'project_id' => $consolidation->project_id,
            'summary' => $consolidation->summary,
            'lessons_count' => $consolidation->lessons_count,
            'confirmed_at' => $consolidation->confirmed_at,
        ];
    }
}
