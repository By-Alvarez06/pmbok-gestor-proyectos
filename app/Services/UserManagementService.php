<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use DomainException;

/**
 * Lógica de negocio para creación, edición, rol y estado de usuarios con protección al último Superadmin.
 */
final class UserManagementService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    /**
     * @param  array{name: string, email: string, role: string, password: string}  $data
     */
    public function create(User $actor, array $data, ?string $ipAddress = null): User
    {
        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'role' => $data['role'],
            'password' => $data['password'],
            'is_active' => true,
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'user.created',
            entityType: 'user',
            entityId: (string) $user->getKey(),
            oldValues: null,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_active' => $user->isActive(),
            ],
            ipAddress: $ipAddress,
        );

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function update(User $actor, User $target, array $data, ?string $ipAddress = null): User
    {
        $previousName = $target->name;
        $previousEmail = $target->email;
        $previousRole = $target->role;

        $newName = trim($data['name']);
        $newEmail = mb_strtolower(trim($data['email']));
        $newRole = UserRole::from($data['role']);

        if (
            $previousRole === UserRole::Superadmin
            && $newRole !== UserRole::Superadmin
            && $target->isActive()
            && $this->otherActiveSuperadminsCount($target) === 0
        ) {
            throw new DomainException('No puedes cambiar el rol del único Superadmin activo del sistema.');
        }

        $target->update([
            'name' => $newName,
            'email' => $newEmail,
            'role' => $newRole->value,
        ]);

        $oldProfile = [];
        $newProfile = [];

        if ($previousName !== $newName) {
            $oldProfile['name'] = $previousName;
            $newProfile['name'] = $newName;
        }

        if ($previousEmail !== $newEmail) {
            $oldProfile['email'] = $previousEmail;
            $newProfile['email'] = $newEmail;
        }

        if ($oldProfile !== []) {
            $this->auditService->record(
                actor: $actor,
                action: 'user.updated',
                entityType: 'user',
                entityId: (string) $target->getKey(),
                oldValues: $oldProfile,
                newValues: $newProfile,
                ipAddress: $ipAddress,
            );
        }

        if ($previousRole !== $newRole) {
            $this->auditService->record(
                actor: $actor,
                action: 'user.role_changed',
                entityType: 'user',
                entityId: (string) $target->getKey(),
                oldValues: ['role' => $previousRole->value],
                newValues: ['role' => $newRole->value],
                ipAddress: $ipAddress,
            );
        }

        return $target;
    }

    public function toggleStatus(User $actor, User $target, ?string $ipAddress = null): User
    {
        $wasActive = $target->isActive();

        if ($wasActive && $target->isSuperadmin() && $this->otherActiveSuperadminsCount($target) === 0) {
            throw new DomainException('No puedes desactivar al único Superadmin activo del sistema.');
        }

        $newState = ! $wasActive;
        $target->update(['is_active' => $newState]);

        $this->auditService->record(
            actor: $actor,
            action: $newState ? 'user.activated' : 'user.deactivated',
            entityType: 'user',
            entityId: (string) $target->getKey(),
            oldValues: ['is_active' => $wasActive],
            newValues: ['is_active' => $newState],
            ipAddress: $ipAddress,
        );

        return $target;
    }

    private function otherActiveSuperadminsCount(User $excluded): int
    {
        return User::query()
            ->where('role', UserRole::Superadmin->value)
            ->where('is_active', true)
            ->where('_id', '!=', $excluded->getKey())
            ->count();
    }
}
