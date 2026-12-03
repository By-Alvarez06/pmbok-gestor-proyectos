<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('permite al Superadmin listar, filtrar, crear, editar y desactivar usuarios', function (): void {
    $superadmin = User::factory()->superadmin()->create([
        'name' => 'Líder PMO',
        'email' => 'lider@pmbok.local',
    ]);
    User::factory()->superadmin()->create(['email' => 'respaldo@pmbok.local']);

    $this->actingAs($superadmin)
        ->get('/admin/usuarios')
        ->assertOk()
        ->assertSee('Gestión de usuarios');

    // Crear gerente
    $this->actingAs($superadmin)
        ->post('/admin/usuarios', [
            'name' => 'Gerente Nuevo',
            'email' => 'GERENTE.NUEVO@PMBOK.LOCAL',
            'role' => UserRole::Administrador->value,
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ])
        ->assertRedirect('/admin/usuarios');

    $created = User::query()->where('email', 'gerente.nuevo@pmbok.local')->first();
    expect($created)->not->toBeNull();

    // Rechaza correo duplicado insensible a mayúsculas
    $this->actingAs($superadmin)
        ->from('/admin/usuarios/crear')
        ->post('/admin/usuarios', [
            'name' => 'Duplicado',
            'email' => 'Gerente.Nuevo@pmbok.local',
            'role' => UserRole::Administrador->value,
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ])
        ->assertSessionHasErrors('email');

    // Editar usuario y cambiar rol
    $this->actingAs($superadmin)
        ->put('/admin/usuarios/'.$created?->getKey(), [
            'name' => 'Gerente Editado',
            'email' => 'gerente.nuevo@pmbok.local',
            'role' => UserRole::Superadmin->value,
        ])
        ->assertRedirect('/admin/usuarios');

    $created?->refresh();
    expect($created?->name)->toBe('Gerente Editado')
        ->and($created?->role)->toBe(UserRole::Superadmin);

    // Filtrar listado
    $this->actingAs($superadmin)
        ->get('/admin/usuarios?search=Gerente+Editado&role=superadmin&status=active')
        ->assertOk()
        ->assertSee('Gerente Editado');

    // Desactivar usuario
    $this->actingAs($superadmin)
        ->patch('/admin/usuarios/'.$created?->getKey().'/estado')
        ->assertRedirect('/admin/usuarios');

    $created?->refresh();
    expect($created?->isActive())->toBeFalse();
});

it('bloquea la desactivación del último Superadmin activo desde la interfaz administrativa', function (): void {
    $onlySuperadmin = User::factory()->superadmin()->create();

    $this->actingAs($onlySuperadmin)
        ->from('/admin/usuarios')
        ->patch('/admin/usuarios/'.$onlySuperadmin->getKey().'/estado')
        ->assertRedirect('/admin/usuarios')
        ->assertSessionHasErrors('user');

    $onlySuperadmin->refresh();
    expect($onlySuperadmin->isActive())->toBeTrue();
});

it('deniega con 403 y audita intentos de un Administrador sobre rutas de gestión de usuarios', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();

    $this->actingAs($manager)->get('/admin/usuarios')->assertForbidden();
    $this->actingAs($manager)->get('/admin/usuarios/crear')->assertForbidden();
    $this->actingAs($manager)->post('/admin/usuarios', [
        'name' => 'Intento',
        'email' => 'intento@pmbok.local',
        'role' => 'administrador',
        'password' => 'Clave12345!',
        'password_confirmation' => 'Clave12345!',
    ])->assertForbidden();
    $this->actingAs($manager)->put('/admin/usuarios/'.$other->getKey(), [
        'name' => 'Otro',
        'email' => $other->email,
        'role' => 'superadmin',
    ])->assertForbidden();
    $this->actingAs($manager)->patch('/admin/usuarios/'.$other->getKey().'/estado')->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'user')->count())->toBe(5);
});
