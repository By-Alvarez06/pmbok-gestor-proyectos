<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserManagementService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('crea un usuario con correo normalizado y registra auditoría sin secretos', function (): void {
    $actor = User::factory()->superadmin()->create();
    $service = app(UserManagementService::class);

    $created = $service->create(
        actor: $actor,
        data: [
            'name' => 'Ana Pérez',
            'email' => '  ANA.PEREZ@PMBOK.LOCAL ',
            'role' => UserRole::Administrador->value,
            'password' => 'ClaveInicial123!',
        ],
        ipAddress: '127.0.0.1',
    );

    expect($created->email)->toBe('ana.perez@pmbok.local')
        ->and($created->role)->toBe(UserRole::Administrador)
        ->and($created->isActive())->toBeTrue();

    $log = AuditLog::query()->where('action', 'user.created')->first();
    expect($log)->not->toBeNull()
        ->and($log?->entity_id)->toBe((string) $created->getKey())
        ->and(json_encode($log?->toArray()))->not->toContain('ClaveInicial123!');
});

it('actualiza datos y audita cambio de rol con valores anterior y nuevo', function (): void {
    $actor = User::factory()->superadmin()->create();
    $target = User::factory()->administrador()->create(['name' => 'Carlos Ruiz']);
    $service = app(UserManagementService::class);

    $updated = $service->update(
        actor: $actor,
        target: $target,
        data: [
            'name' => 'Carlos Ruiz Gómez',
            'email' => $target->email,
            'role' => UserRole::Superadmin->value,
        ],
    );

    expect($updated->name)->toBe('Carlos Ruiz Gómez')
        ->and($updated->role)->toBe(UserRole::Superadmin);

    expect(AuditLog::query()->where('action', 'user.updated')->exists())->toBeTrue();

    $roleLog = AuditLog::query()->where('action', 'user.role_changed')->first();
    expect($roleLog)->not->toBeNull()
        ->and($roleLog?->old_values)->toBe(['role' => 'administrador'])
        ->and($roleLog?->new_values)->toBe(['role' => 'superadmin']);
});

it('impide desactivar o degradar al último Superadmin activo', function (): void {
    $onlyAdmin = User::factory()->superadmin()->create();
    $service = app(UserManagementService::class);

    expect(fn () => $service->toggleStatus($onlyAdmin, $onlyAdmin))
        ->toThrow(DomainException::class);

    expect(fn () => $service->update($onlyAdmin, $onlyAdmin, [
        'name' => $onlyAdmin->name,
        'email' => $onlyAdmin->email,
        'role' => UserRole::Administrador->value,
    ]))->toThrow(DomainException::class);
});

it('permite desactivar y reactivar usuarios cuando existe otro Superadmin activo', function (): void {
    $actor = User::factory()->superadmin()->create();
    $target = User::factory()->administrador()->create();
    $service = app(UserManagementService::class);

    $deactivated = $service->toggleStatus($actor, $target);
    expect($deactivated->isActive())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'user.deactivated')->exists())->toBeTrue();

    $reactivated = $service->toggleStatus($actor, $deactivated);
    expect($reactivated->isActive())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'user.activated')->exists())->toBeTrue();
});
