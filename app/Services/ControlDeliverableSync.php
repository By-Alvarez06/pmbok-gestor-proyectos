<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;

/**
 * Mantiene los entregables de Seguimiento y control alineados con los datos reales (spec 008, FR-010).
 */
final class ControlDeliverableSync
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function recalculate(Project $project, ?User $actor, string $source, ?string $ipAddress = null): void
    {
        if ($project->current_phase !== ProjectPhase::SeguimientoControl || $project->isArchived()) {
            return;
        }

        foreach ($this->completeness($project) as $code => $state) {
            $this->phaseEngine->syncManagedDeliverable($project, $code, $state['done'], $actor, $state['note'], $source, $ipAddress);
        }
    }

    /**
     * @return array<string, array{done: bool, note: string}>
     */
    public function completeness(Project $project): array
    {
        $id = (string) $project->getKey();
        $measurements = PerformanceMeasurement::query()->where('project_id', $id)->count();
        $lessons = LessonLearned::query()->where('project_id', $id)->count();
        $risks = RiskTracking::query()->where('project_id', $id)->count();
        $resolved = ChangeRequest::query()->where('project_id', $id)
            ->whereIn('status', [ChangeRequestStatus::Aprobada->value, ChangeRequestStatus::Rechazada->value])
            ->count();
        $pending = ChangeRequest::query()->where('project_id', $id)->where('status', ChangeRequestStatus::Pendiente->value)->count();

        return [
            'seg-valor-ganado-semaforos' => [
                'done' => $measurements >= 1,
                'note' => 'Mediciones guardadas: '.$measurements.'.',
            ],
            'seg-riesgos-cambios-lecciones' => [
                'done' => $lessons >= 1 && ($resolved >= 1 || $risks >= 1) && $pending === 0,
                'note' => 'Lecciones: '.$lessons.' · riesgos con seguimiento: '.$risks.' · solicitudes resueltas: '.$resolved.' · pendientes: '.$pending.'.',
            ],
        ];
    }
}
