<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Políticas de aislamiento estricto por proyecto asignado (solo lectura para Superadmin).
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

    public function manage(User $actor, Project $project): bool
    {
        return $actor->isActive()
            && $actor->isAdministrador()
            && (string) $project->manager_id === (string) $actor->getKey();
    }
}
