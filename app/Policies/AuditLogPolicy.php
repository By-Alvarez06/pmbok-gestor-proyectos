<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Políticas de consulta exclusiva para Superadmin e inmutabilidad estricta de la bitácora.
 */
final class AuditLogPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->isSuperadmin();
    }

    public function update(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $actor, AuditLog $auditLog): bool
    {
        return false;
    }
}
