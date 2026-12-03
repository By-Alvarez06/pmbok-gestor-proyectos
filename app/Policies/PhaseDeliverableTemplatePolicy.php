<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PhaseDeliverableTemplate;
use App\Models\User;

/**
 * Reglas de autorización exclusivas del Superadmin sobre el catálogo de entregables PMBOK 7.
 */
final class PhaseDeliverableTemplatePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function update(User $actor, PhaseDeliverableTemplate $template): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function toggleActive(User $actor, PhaseDeliverableTemplate $template): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }
}
