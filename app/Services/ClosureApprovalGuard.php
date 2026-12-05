<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PhaseApprovalGuard;
use App\Enums\ProjectPhase;
use App\Models\Project;
use DomainException;

/**
 * Impide solicitar o aprobar el cierre mientras no se cumplan las condiciones (spec 009, FR-008).
 */
final class ClosureApprovalGuard implements PhaseApprovalGuard
{
    public function __construct(private readonly ClosureConditions $conditions) {}

    public function phase(): ProjectPhase
    {
        return ProjectPhase::Cierre;
    }

    public function assertCanLeave(Project $project): void
    {
        $result = $this->conditions->evaluate($project);
        if ($result['blocking_met']) {
            return;
        }

        $reasons = [];
        if (! $result['deliverables']['met']) {
            $reasons[] = 'entregables sin aceptar ('.implode(', ', array_column($result['deliverables']['pending'], 'name')).')';
        }
        if (! $result['changes']['met']) {
            $reasons[] = 'solicitudes de cambio pendientes ('.implode(', ', array_column($result['changes']['pending'], 'title')).')';
        }
        if (! $result['report']['met']) {
            $reasons[] = 'falta generar el informe final';
        }
        if (! $result['lessons']['met']) {
            $reasons[] = 'falta confirmar la consolidación de lecciones aprendidas';
        }

        throw new DomainException('No se puede cerrar el proyecto: '.implode('; ', $reasons).'.');
    }
}
