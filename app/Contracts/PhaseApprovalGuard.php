<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ProjectPhase;
use App\Models\Project;
use DomainException;

/**
 * Condición adicional que una fase debe cumplir para solicitar o aprobar su salida.
 */
interface PhaseApprovalGuard
{
    public function phase(): ProjectPhase;

    /**
     * @throws DomainException con el motivo cuando la fase no puede cerrarse
     */
    public function assertCanLeave(Project $project): void;
}
