<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('redirige a /login cuando un usuario sin sesión intenta acceder al panel', function (): void {
    $this->get('/panel')
        ->assertRedirect('/login');
});

it('permite iniciar sesión con correo normalizado, actualiza último acceso y audita el evento', function (): void {
    $user = User::factory()->administrador()->create([
        'name' => 'Gerente Uno',
        'email' => 'gerente1@pmbok.local',
        'password' => 'ClaveValida123!',
    ]);

    $response = $this->post('/login', [
        'email' => '  GERENTE1@PMBOK.LOCAL ',
        'password' => 'ClaveValida123!',
    ]);

    $response->assertRedirect('/panel');
    $this->assertAuthenticatedAs($user);

    $this->get('/panel')
        ->assertOk()
        ->assertSee('<html lang="es"', false)
        ->assertSee('Bienvenido, Gerente Uno');

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull();

    $log = AuditLog::query()->where('action', 'auth.login_succeeded')->first();
    expect($log)->not->toBeNull()
        ->and($log?->actor_id)->toBe((string) $user->getKey())
        ->and($log?->entity_type)->toBe('auth');
});

it('rechaza credenciales inválidas con mensaje genérico y registra fallo sin exponer la contraseña', function (): void {
    User::factory()->create([
        'email' => 'gerente2@pmbok.local',
        'password' => 'Correcta123!',
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => 'gerente2@pmbok.local',
            'password' => 'ClaveIncorrecta999!',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $log = AuditLog::query()->where('action', 'auth.login_failed')->first();
    expect($log)->not->toBeNull()
        ->and($log?->actor_email)->toBe('gerente2@pmbok.local')
        ->and($log?->new_values)->toBe(['reason' => 'invalid_credentials'])
        ->and(json_encode($log?->toArray()))->not->toContain('ClaveIncorrecta999!');
});

it('impide iniciar sesión a cuentas desactivadas', function (): void {
    User::factory()->inactive()->create([
        'email' => 'inactivo@pmbok.local',
        'password' => 'ClaveValida123!',
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => 'inactivo@pmbok.local',
            'password' => 'ClaveValida123!',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $log = AuditLog::query()->where('action', 'auth.login_failed')->first();
    expect($log?->new_values)->toBe(['reason' => 'inactive_account']);
});

it('expulsa inmediatamente a un usuario desactivado con sesión abierta y audita la revocación', function (): void {
    $user = User::factory()->create([
        'email' => 'activo@pmbok.local',
    ]);

    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get('/panel')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    $log = AuditLog::query()->where('action', 'auth.session_revoked')->first();
    expect($log)->not->toBeNull()
        ->and($log?->actor_id)->toBe((string) $user->getKey());
});

it('cierra la sesión del usuario, registra auditoría y protege rutas posteriores', function (): void {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/login');

    $this->assertGuest();

    expect(AuditLog::query()->where('action', 'auth.logout')->exists())->toBeTrue();

    $this->get('/panel')->assertRedirect('/login');
});
