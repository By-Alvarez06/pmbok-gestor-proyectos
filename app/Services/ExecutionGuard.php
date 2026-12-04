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

    /** Variante para entregables y lecciones, que también se mantienen en Cierre (spec 009). */
    public function assertWritableThroughClosure(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if (! in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre], true)) {
            throw new DomainException('Los entregables y las lecciones solo pueden modificarse entre Ejecución y Cierre.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar el proyecto hasta que la PMO la resuelva.');
        }
    }
}
