<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;

/**
 * Políticas de aislamiento por proyecto, gestión del portafolio PMO y gobierno de fases.
 */
final class ProjectPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function view(User $actor, Project $project): bool
    {
        if (! $actor->isActive()) {
            return false;
        }

        if ($actor->isSuperadmin()) {
            return true;
        }

        return (string) $project->manager_id === (string) $actor->getKey();
    }

    public function update(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isSuperadmin()
            && $project->isActive();
    }

    public function manage(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isAdministrador()
            && $project->isActive()
            && (string) $project->manager_id === (string) $actor->getKey();
    }

    public function editCharter(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && $project->current_phase === ProjectPhase::Inicio;
    }

    public function editPlan(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && $project->current_phase === ProjectPhase::Planificacion;
    }

    public function editExecution(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl], true);
    }

    public function editControl(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && $project->current_phase === ProjectPhase::SeguimientoControl;
    }

    public function editClosure(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && $project->current_phase === ProjectPhase::Cierre;
    }

    public function editDeliverables(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project)
            && in_array($project->current_phase, [ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre], true);
    }

    public function editLessons(User $actor, Project $project): bool
    {
        return $this->editDeliverables($actor, $project);
    }

    public function decideChange(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isSuperadmin()
            && $project->isActive()
            && $project->current_phase === ProjectPhase::SeguimientoControl;
    }

    public function recordSponsorDecision(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isSuperadmin()
            && $project->isActive()
            && $project->current_phase === ProjectPhase::Inicio;
    }

    public function viewPortfolioCmi(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function manageScorecard(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function editScorecardData(User $actor, Project $project): bool
    {
        return $this->manage($actor, $project);
    }

    public function reviewPhaseTransition(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isSuperadmin()
            && $project->isActive();
    }

    public function rollbackPhase(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isSuperadmin()
            && $project->isActive()
            && $project->current_phase !== ProjectPhase::Inicio;
    }
}
