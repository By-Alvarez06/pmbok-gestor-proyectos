<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Services\AuditService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('sanitiza recursivamente secretos, tokens y contraseñas al registrar auditoría', function (): void {
    $actor = User::factory()->superadmin()->create([
        'name' => 'Líder PMO',
        'email' => 'lider@pmbok.local',
    ]);

    $service = new AuditService;

    $log = $service->record(
        actor: $actor,
        action: 'user.created',
        entityType: 'user',
        entityId: 'user-123',
        oldValues: [
            'credentials' => [
                'current_password' => 'SecretaVieja123',
                'remember_token' => 'tok_old',
            ],
        ],
        newValues: [
            'name' => 'Gerente Nuevo',
            'password' => 'SecretaNueva123',
            'reset_token' => 'tok_abc',
            'nested' => [
                'client_secret' => 'cs_999',
                'api_key' => 'ak_888',
                'role' => 'administrador',
            ],
        ],
        ipAddress: '127.0.0.1',
    );

    expect($log->old_values['credentials']['current_password'])->toBe('[REDACTADO]')
        ->and($log->old_values['credentials']['remember_token'])->toBe('[REDACTADO]')
        ->and($log->new_values['name'])->toBe('Gerente Nuevo')
        ->and($log->new_values['password'])->toBe('[REDACTADO]')
        ->and($log->new_values['reset_token'])->toBe('[REDACTADO]')
        ->and($log->new_values['nested']['client_secret'])->toBe('[REDACTADO]')
        ->and($log->new_values['nested']['api_key'])->toBe('[REDACTADO]')
        ->and($log->new_values['nested']['role'])->toBe('administrador');
});

it('normaliza fallbackEmail cuando el evento ocurre sin actor autenticado', function (): void {
    $service = new AuditService;

    $log = $service->record(
        actor: null,
        action: 'auth.login_failed',
        entityType: 'auth',
        fallbackEmail: '  ADMIN@PMBOK.LOCAL ',
    );

    expect($log->actor_id)->toBeNull()
        ->and($log->actor_email)->toBe('admin@pmbok.local');
});

it('impide modificar o eliminar registros de auditoría lanzando LogicException', function (): void {
    $actor = User::factory()->superadmin()->create();
    $service = new AuditService;

    $log = $service->record(
        actor: $actor,
        action: 'user.updated',
        entityType: 'user',
        entityId: (string) $actor->getKey(),
        newValues: ['name' => 'Nombre Final'],
    );

    expect(static fn (): bool => $log->update(['action' => 'manipulated']))
        ->toThrow(LogicException::class)
        ->and(static fn (): ?bool => $log->delete())
        ->toThrow(LogicException::class);

    $persisted = AuditLog::query()->find($log->getKey());
    expect($persisted)->not->toBeNull()
        ->and($persisted?->action)->toBe('user.updated');
});

it('autoriza en AuditLogPolicy solo al Superadmin activo y prohíbe editar o eliminar registros', function (): void {
    $policy = new AuditLogPolicy;
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $log = (new AuditService)->record($superadmin, 'auth.login_succeeded', 'auth');

    expect($policy->viewAny($superadmin))->toBeTrue()
        ->and($policy->viewAny($manager))->toBeFalse()
        ->and($policy->viewAny($inactiveSuperadmin))->toBeFalse()
        ->and($policy->update($superadmin, $log))->toBeFalse()
        ->and($policy->delete($superadmin, $log))->toBeFalse();
});
