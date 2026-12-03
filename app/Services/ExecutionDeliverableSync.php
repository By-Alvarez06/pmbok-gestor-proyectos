<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;

/**
 * Mantiene los entregables de Ejecución alineados con los datos reales (spec 007, FR-008).
 */
final class ExecutionDeliverableSync
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function recalculate(Project $project, ?User $actor, string $source, ?string $ipAddress = null): void
    {
        if ($project->current_phase !== ProjectPhase::Ejecucion || $project->isArchived()) {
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
        $tasks = ProjectTask::query()->where('project_id', $id)->count();
        $entries = WorkEntry::query()->where('project_id', $id)->count();
        $accepted = ProjectDeliverable::query()->where('project_id', $id)->where('status', DeliverableAcceptanceStatus::Aceptado->value)->count();
        $criticalOpen = Incident::query()->where('project_id', $id)
            ->where('status', IncidentStatus::Abierto->value)
            ->where('priority', IncidentPriority::Critica->value)
            ->count();

        return [
            'eje-seguimiento-tareas' => [
                'done' => $tasks >= 1,
                'note' => 'Tareas registradas: '.$tasks.'.',
            ],
            'eje-horas-costos-reales' => [
                'done' => $entries >= 1,
                'note' => 'Registros de trabajo: '.$entries.'.',
            ],
            'eje-incidentes-aceptacion' => [
                'done' => $accepted >= 1 && $criticalOpen === 0,
                'note' => 'Entregables aceptados: '.$accepted.' · Incidentes críticos abiertos: '.$criticalOpen.'.',
            ],
        ];
    }
}
