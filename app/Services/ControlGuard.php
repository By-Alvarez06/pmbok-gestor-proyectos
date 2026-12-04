<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use DomainException;

/**
 * Reglas comunes de escritura del seguimiento y control (spec 008, FR-013).
 */
final class ControlGuard
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($project->current_phase !== ProjectPhase::SeguimientoControl) {
            throw new DomainException('El seguimiento y control solo puede modificarse mientras el proyecto está en Seguimiento y control.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar el seguimiento hasta que la PMO la resuelva.');
        }
    }
}
