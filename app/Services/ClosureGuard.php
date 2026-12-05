<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Project;
use DomainException;

/**
 * Reglas comunes de escritura del cierre (spec 009, FR-011).
 */
final class ClosureGuard
{
    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function assertWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($project->current_phase !== ProjectPhase::Cierre) {
            throw new DomainException('El cierre solo puede modificarse mientras el proyecto está en Cierre.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar el cierre hasta que la PMO la resuelva.');
        }
    }
}
