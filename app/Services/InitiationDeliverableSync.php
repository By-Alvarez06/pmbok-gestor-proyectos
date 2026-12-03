<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;

/**
 * Recalcula los tres entregables de Inicio a partir del acta y del registro de interesados (FR-017).
 */
final class InitiationDeliverableSync
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function recalculate(Project $project, ?User $actor, string $source, ?string $ipAddress = null): void
    {
        if ($project->current_phase !== ProjectPhase::Inicio || $project->isArchived()) {
            return;
        }

        $charter = ProjectCharter::query()->where('project_id', (string) $project->getKey())->first();
        $status = $charter instanceof ProjectCharter ? $charter->status : null;
        $stakeholderCount = Stakeholder::query()->where('project_id', (string) $project->getKey())->count();

        $charterReady = in_array($status, [CharterStatus::ListaParaAprobacion, CharterStatus::Aprobada], true);
        $charterApproved = $status === CharterStatus::Aprobada;

        $this->phaseEngine->syncManagedDeliverable(
            $project,
            'ini-acta-constitucion',
            $charterReady,
            $actor,
            $charterReady ? 'Acta completa ('.$status->label().').' : 'Acta pendiente de completar.',
            $source,
            $ipAddress,
        );

        $this->phaseEngine->syncManagedDeliverable(
            $project,
            'ini-registro-interesados',
            $stakeholderCount > 0,
            $actor,
            $stakeholderCount > 0 ? 'Interesados registrados: '.$stakeholderCount.'.' : 'Sin interesados registrados.',
            $source,
            $ipAddress,
        );

        $approvedOn = $charter instanceof ProjectCharter && $charterApproved ? $charter->latestDecision()['decided_on'] ?? null : null;

        $this->phaseEngine->syncManagedDeliverable(
            $project,
            'ini-aprobacion-sponsor',
            $charterApproved,
            $actor,
            $charterApproved
                ? 'Acta aprobada por el sponsor'.(is_string($approvedOn) ? ' el '.$approvedOn : '').'.'
                : 'Acta sin aprobación vigente del sponsor.',
            $source,
            $ipAddress,
        );
    }
}
