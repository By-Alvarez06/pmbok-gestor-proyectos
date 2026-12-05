<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;

/**
 * Mantiene los entregables de Cierre alineados con los datos reales (spec 009, FR-007).
 */
final class ClosureDeliverableSync
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngine,
        private readonly ClosureConditions $conditions,
    ) {}

    public function recalculate(Project $project, ?User $actor, string $source, ?string $ipAddress = null): void
    {
        if ($project->current_phase !== ProjectPhase::Cierre || $project->isArchived()) {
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
        $result = $this->conditions->evaluate($project);
        $acceptance = $result['deliverables']['met'] && $result['changes']['met'] && $result['report']['met'];

        return [
            'cie-aceptacion-informe-final' => [
                'done' => $acceptance,
                'note' => 'Entregables sin aceptar: '.count($result['deliverables']['pending']).' · solicitudes pendientes: '.count($result['changes']['pending']).' · informe final: '.($result['report']['met'] ? 'generado' : 'sin generar').'.',
            ],
            'cie-lecciones-aprendidas' => [
                'done' => $result['lessons']['met'],
                'note' => 'Lecciones: '.$result['lessons']['count'].' · consolidación: '.($result['lessons']['confirmed'] ? 'confirmada' : 'sin confirmar o desactualizada').'.',
            ],
        ];
    }
}
