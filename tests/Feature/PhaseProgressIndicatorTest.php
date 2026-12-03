<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('muestra el indicador guiado de 5 fases, lista de pendientes, resumen de fases aprobadas y estado vacío del historial', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $superadmin = User::factory()->superadmin()->create(['name' => 'Líder PMO']);
    $manager = User::factory()->administrador()->create(['name' => 'Gerente Alpha']);
    $project = Project::factory()->create([
        'code' => 'PMBOK-601',
        'name' => 'Proyecto Indicador',
        'manager_id' => (string) $manager->getKey(),
    ]);

    // En Inicio sin transiciones: muestra pendientes, aria-current="step" y estado vacío
    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey())
        ->assertOk()
        ->assertSee('aria-current="step"', false)
        ->assertSee('Entregables obligatorios completos: 0 / 3')
        ->assertSee('Acta de constitución del proyecto')
        ->assertSee('Este proyecto aún no registra solicitudes ni aprobaciones de transición entre fases.');

    // Completa Inicio y avanza a Planificación
    $engine = new PhaseEngineService(new AuditService);
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Inicio->value)->get() as $template) {
        $engine->toggleDeliverable($manager, $project, $template, true, 'Aprobado comité');
        $project->refresh();
    }
    $req = $engine->requestTransition($manager, $project, 'Inicio terminado');
    $engine->approveTransition($superadmin, $req, 'Paso aprobado a Planificación');
    $project->refresh();

    // Al avanzar a Planificación muestra la instantánea de fase aprobada y el historial cronológico
    $this->actingAs($manager)
        ->get('/proyectos/'.$project->getKey())
        ->assertOk()
        ->assertSee('1. Completada')
        ->assertSee('2. Actual')
        ->assertSee('Fases aprobadas e instantáneas históricas')
        ->assertSee('Paso aprobado a Planificación');
});

it('muestra en el panel inicial del Superadmin el conteo de solicitudes de paso pendientes y accesos rápidos PMO', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create([
        'code' => 'PMBOK-602',
        'manager_id' => (string) $manager->getKey(),
    ]);

    PhaseTransition::query()->create([
        'project_id' => (string) $project->getKey(),
        'transition_type' => 'avance',
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => (string) $manager->getKey(),
        'requested_by_name' => $manager->name,
        'request_comment' => 'Solicito aprobación de paso.',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($superadmin)
        ->get('/panel')
        ->assertOk()
        ->assertSee('Solicitudes de paso pendientes: 1')
        ->assertSee('Registrar proyecto')
        ->assertSee('Entregables PMBOK');
});
