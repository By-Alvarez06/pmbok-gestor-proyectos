<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('muestra a cada Administrador únicamente sus proyectos asignados y al Superadmin el portafolio completo en lectura', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $managerA = User::factory()->administrador()->create(['name' => 'Gerente Alpha']);
    $managerB = User::factory()->administrador()->create(['name' => 'Gerente Beta']);

    $projectA = Project::factory()->create([
        'code' => 'PMBOK-001',
        'name' => 'Portal Académico Alpha',
        'manager_id' => (string) $managerA->getKey(),
    ]);

    $projectB = Project::factory()->create([
        'code' => 'PMBOK-002',
        'name' => 'ERP Financiero Beta',
        'manager_id' => (string) $managerB->getKey(),
    ]);

    $this->actingAs($managerA)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('Portal Académico Alpha')
        ->assertDontSee('ERP Financiero Beta');

    $this->actingAs($managerB)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('ERP Financiero Beta')
        ->assertDontSee('Portal Académico Alpha');

    $this->actingAs($superadmin)
        ->get('/proyectos')
        ->assertOk()
        ->assertSee('Portal Académico Alpha')
        ->assertSee('ERP Financiero Beta');

    // Solo el gerente asignado puede editar el resumen operativo
    $this->actingAs($managerA)
        ->get('/proyectos/'.$projectA->getKey())
        ->assertOk()
        ->assertSee('Guardar resumen');

    $this->actingAs($managerA)
        ->put('/proyectos/'.$projectA->getKey(), [
            'summary' => 'Alcance actualizado desde la fase de planificación.',
        ])
        ->assertRedirect('/proyectos/'.$projectA->getKey());

    $projectA->refresh();
    expect($projectA->summary)->toBe('Alcance actualizado desde la fase de planificación.');

    // Superadmin solo consulta en modo lectura
    $this->actingAs($superadmin)
        ->get('/proyectos/'.$projectA->getKey())
        ->assertOk()
        ->assertSee('Solo lectura')
        ->assertDontSee('Guardar resumen');

    $this->actingAs($superadmin)
        ->put('/proyectos/'.$projectA->getKey(), [
            'summary' => 'Intento de edición por Superadmin',
        ])
        ->assertForbidden();

    // Silenciar variable no usada en este escenario
    expect($projectB->code)->toBe('PMBOK-002');
});

it('deniega con 403 y registra auditoría access.denied cuando un Administrador intenta acceder o editar un proyecto ajeno', function (): void {
    $managerA = User::factory()->administrador()->create();
    $managerB = User::factory()->administrador()->create();

    $projectB = Project::factory()->create([
        'code' => 'PMBOK-099',
        'name' => 'Proyecto Confidencial Beta',
        'manager_id' => (string) $managerB->getKey(),
    ]);

    $this->actingAs($managerA)
        ->get('/proyectos/'.$projectB->getKey())
        ->assertForbidden();

    $this->actingAs($managerA)
        ->put('/proyectos/'.$projectB->getKey(), [
            'summary' => 'Modificación no autorizada',
        ])
        ->assertForbidden();

    $logs = AuditLog::query()
        ->where('action', 'access.denied')
        ->where('entity_type', 'project')
        ->where('actor_id', (string) $managerA->getKey())
        ->get();

    expect($logs)->toHaveCount(2);
});

it('revoca o concede acceso inmediatamente al reasignar manager_id de un proyecto', function (): void {
    $managerA = User::factory()->administrador()->create();
    $managerB = User::factory()->administrador()->create();

    $project = Project::factory()->create([
        'code' => 'PMBOK-050',
        'name' => 'Migración Cloud',
        'manager_id' => (string) $managerA->getKey(),
    ]);

    $this->actingAs($managerA)->get('/proyectos/'.$project->getKey())->assertOk();
    $this->actingAs($managerB)->get('/proyectos/'.$project->getKey())->assertForbidden();

    $project->update(['manager_id' => (string) $managerB->getKey()]);

    $this->actingAs($managerA)->get('/proyectos/'.$project->getKey())->assertForbidden();
    $this->actingAs($managerB)->get('/proyectos/'.$project->getKey())->assertOk();
});

it('impide a otro Administrador o al propio gerente cruzar acciones de entregables o aprobación de fases', function (): void {
    $managerA = User::factory()->administrador()->create();
    $managerB = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $projectA = Project::factory()->create(['manager_id' => (string) $managerA->getKey()]);
    $template = PhaseDeliverableTemplate::factory()->create(['phase' => ProjectPhase::Inicio->value]);

    $pending = PhaseTransition::query()->create([
        'project_id' => (string) $projectA->getKey(),
        'transition_type' => 'avance',
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => (string) $managerA->getKey(),
        'requested_by_name' => $managerA->name,
        'request_comment' => 'Solicitud válida de prueba',
        'requested_at' => now('UTC'),
    ]);

    // Otro Administrador ni Superadmin pueden marcar entregables o solicitar paso
    $this->actingAs($managerB)
        ->patch('/proyectos/'.$projectA->getKey().'/entregables/'.$template->getKey(), ['completed' => '1'])
        ->assertForbidden();

    $this->actingAs($superadmin)
        ->patch('/proyectos/'.$projectA->getKey().'/entregables/'.$template->getKey(), ['completed' => '1'])
        ->assertForbidden();

    $this->actingAs($managerB)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones', ['comment' => 'Intento ajeno'])
        ->assertForbidden();

    // Administrador no puede autoaprobar, rechazar ni retroceder
    $this->actingAs($managerA)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones/'.$pending->getKey().'/aprobar', ['comment' => 'Autoaprobación'])
        ->assertForbidden();

    $this->actingAs($managerA)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones/'.$pending->getKey().'/rechazar', ['comment' => 'Autorechazo'])
        ->assertForbidden();

    $this->actingAs($managerA)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones/retroceder', ['comment' => 'Retroceso no autorizado'])
        ->assertForbidden();
});
