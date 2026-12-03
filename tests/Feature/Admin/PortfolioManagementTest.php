<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('permite al Superadmin crear proyectos con gerente activo, normalizar código y rechazar duplicados o gerentes inválidos', function (): void {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Líder PMO']);
    $manager = User::factory()->administrador()->create(['name' => 'Gerente Alpha']);
    $inactiveManager = User::factory()->administrador()->inactive()->create(['name' => 'Gerente Inactivo']);

    $this->actingAs($superadmin)
        ->get('/admin/proyectos/crear')
        ->assertOk()
        ->assertSee('Registrar proyecto')
        ->assertSee('Gerente Alpha')
        ->assertDontSee('Gerente Inactivo');

    // Alta exitosa en fase Inicio y estado Activo con normalización de código
    $this->actingAs($superadmin)
        ->post('/admin/proyectos', [
            'code' => '  pmbok-301 ',
            'name' => 'Sistema Integrado de Nómina',
            'manager_id' => (string) $manager->getKey(),
            'summary' => 'Proyecto estratégico para automatizar planillas.',
            'planned_start_date' => '2026-12-15',
            'planned_budget' => '45000.50',
        ])
        ->assertRedirect();

    $project = Project::query()->where('code', 'PMBOK-301')->first();
    expect($project)->not->toBeNull()
        ->and($project?->current_phase)->toBe(ProjectPhase::Inicio)
        ->and($project?->status)->toBe(ProjectStatus::Activo)
        ->and($project?->manager_id)->toBe((string) $manager->getKey());

    // El gerente asignado ya lo visualiza en su portafolio aislado
    $this->actingAs($manager)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('PMBOK-301')
        ->assertSee('Sistema Integrado de Nómina');

    // Auditoría de creación
    $createdLog = AuditLog::query()
        ->where('action', 'project.created')
        ->where('entity_id', (string) $project?->getKey())
        ->first();
    expect($createdLog)->not->toBeNull();

    // Rechaza código duplicado insensible a mayúsculas
    $this->actingAs($superadmin)
        ->from('/admin/proyectos/crear')
        ->post('/admin/proyectos', [
            'code' => 'PmBok-301',
            'name' => 'Otro Proyecto',
            'manager_id' => (string) $manager->getKey(),
        ])
        ->assertSessionHasErrors('code');

    // Rechaza asignar Superadmin o usuario inactivo
    $this->actingAs($superadmin)
        ->from('/admin/proyectos/crear')
        ->post('/admin/proyectos', [
            'code' => 'PMBOK-302',
            'name' => 'Proyecto Inválido',
            'manager_id' => (string) $superadmin->getKey(),
        ])
        ->assertSessionHasErrors('manager_id');

    $this->actingAs($superadmin)
        ->from('/admin/proyectos/crear')
        ->post('/admin/proyectos', [
            'code' => 'PMBOK-303',
            'name' => 'Proyecto Inactivo',
            'manager_id' => (string) $inactiveManager->getKey(),
        ])
        ->assertSessionHasErrors('manager_id');
});

it('permite al Superadmin editar, reasignar gerente y filtrar el portafolio completo', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->administrador()->create(['name' => 'Gerente Uno']);
    $managerB = User::factory()->administrador()->create(['name' => 'Gerente Dos']);

    $projectA = Project::factory()->inPhase(ProjectPhase::Inicio)->create([
        'code' => 'PMBOK-401',
        'name' => 'Portal Clientes',
        'manager_id' => (string) $managerA->getKey(),
    ]);

    $projectB = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'code' => 'PMBOK-402',
        'name' => 'Motor Analítico',
        'manager_id' => (string) $managerB->getKey(),
    ]);

    $projectArchived = Project::factory()->archived()->create([
        'code' => 'PMBOK-499',
        'name' => 'Proyecto Histórico',
        'manager_id' => (string) $managerB->getKey(),
    ]);

    // Editar y reasignar gerente de projectA a managerB
    $this->actingAs($superadmin)
        ->get('/admin/proyectos/'.$projectA->getKey().'/editar')
        ->assertOk()
        ->assertSee('Portal Clientes');

    $this->actingAs($superadmin)
        ->put('/admin/proyectos/'.$projectA->getKey(), [
            'code' => 'PMBOK-401',
            'name' => 'Portal Clientes Renovado',
            'manager_id' => (string) $managerB->getKey(),
            'summary' => 'Reasignado a Gerente Dos.',
        ])
        ->assertRedirect('/proyectos');

    $projectA->refresh();
    expect($projectA->name)->toBe('Portal Clientes Renovado')
        ->and($projectA->manager_id)->toBe((string) $managerB->getKey());

    // Cambio inmediato de aislamiento
    $this->actingAs($managerA)->get('/proyectos/'.$projectA->getKey())->assertForbidden();
    $this->actingAs($managerB)->get('/proyectos/'.$projectA->getKey())->assertOk();

    expect(AuditLog::query()->where('action', 'project.updated')->where('entity_id', (string) $projectA->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project.manager_reassigned')->where('entity_id', (string) $projectA->getKey())->exists())->toBeTrue();

    // Filtros combinados en /proyectos
    $this->actingAs($superadmin)
        ->get('/proyectos?phase=ejecucion&manager_id='.$managerB->getKey().'&status=activo&search=Analítico')
        ->assertOk()
        ->assertSee('PMBOK-402')
        ->assertDontSee('PMBOK-401')
        ->assertDontSee('PMBOK-499');

    // Estado vacío cuando no hay coincidencias
    $this->actingAs($superadmin)
        ->get('/proyectos?search=InexistenteXYZ')
        ->assertOk()
        ->assertSee('No hay proyectos disponibles');

    // Proyecto archivado bloquea edición PMO con 403
    $this->actingAs($superadmin)
        ->get('/admin/proyectos/'.$projectArchived->getKey().'/editar')
        ->assertForbidden();
});

it('deniega con 403 y audita access.denied cuando un Administrador intenta crear o editar proyectos PMO', function (): void {
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $this->actingAs($manager)->get('/admin/proyectos/crear')->assertForbidden();
    $this->actingAs($manager)->post('/admin/proyectos', [
        'code' => 'PMBOK-999',
        'name' => 'No Permitido',
        'manager_id' => (string) $manager->getKey(),
    ])->assertForbidden();
    $this->actingAs($manager)->get('/admin/proyectos/'.$project->getKey().'/editar')->assertForbidden();
    $this->actingAs($manager)->put('/admin/proyectos/'.$project->getKey(), [
        'code' => $project->code,
        'name' => 'Alterado',
        'manager_id' => (string) $manager->getKey(),
    ])->assertForbidden();

    $deniedCount = AuditLog::query()
        ->where('action', 'access.denied')
        ->where('entity_type', 'project')
        ->where('actor_id', (string) $manager->getKey())
        ->count();

    expect($deniedCount)->toBe(4);
});
