<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * Reglas de autorización exclusivas del Superadmin para gestionar usuarios.
 */
final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function toggleStatus(User $actor, User $target): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }
}
