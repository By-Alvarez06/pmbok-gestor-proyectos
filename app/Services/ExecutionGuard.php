<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use DomainException;

/**
 * Reglas comunes de escritura de los datos de ejecución (spec 007, FR-012).
 */
final class ExecutionGuard
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true)) {
            throw new DomainException('Los datos de ejecución solo pueden modificarse mientras el proyecto está en Ejecución o en Seguimiento y control.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar la ejecución hasta que la PMO la resuelva.');
        }
    }
}
