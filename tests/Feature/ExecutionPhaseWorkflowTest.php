<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('lleva un proyecto de Ejecución a Seguimiento y control con datos reales y congela el resumen', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0],
        ]]]],
    ]);
    $base = '/proyectos/'.$project->getKey();

    // Sin datos no se puede solicitar el paso
    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Intento prematuro de pasar.'])->assertSessionHasErrors('transition');

    $this->actingAs($manager)->post($base.'/ejecucion/tareas', ['name' => 'Maquetar', 'assignee_name' => 'Ana Ruiz', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10'])->assertRedirect();
    $task = ProjectTask::query()->firstOrFail();
    $this->actingAs($manager)->post($base.'/ejecucion/horas', ['task_id' => (string) $task->getKey(), 'date' => '2026-11-02', 'hours' => '4', 'cost' => '100', 'member_name' => 'Ana Ruiz'])->assertRedirect();
    $this->actingAs($manager)->get($base.'/ejecucion/entregables')->assertOk();
    $deliverable = ProjectDeliverable::query()->firstOrFail();
    $this->actingAs($manager)->patch($base.'/ejecucion/entregables/'.$deliverable->getKey().'/presentar');
    $this->actingAs($manager)->patch($base.'/ejecucion/entregables/'.$deliverable->getKey().'/decision', ['decision' => 'aceptado', 'decided_by' => 'Marta Gil'])->assertRedirect();

    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Ejecución completa, pasamos al control.'])->assertSessionHasNoErrors();
    $transition = PhaseTransition::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    // Con la solicitud pendiente la ejecución queda en solo lectura
    $this->actingAs($manager)->from($base.'/ejecucion')->post($base.'/ejecucion/tareas', ['name' => 'Otra', 'assignee_name' => 'Ana', 'start_date' => '2026-11-01', 'end_date' => '2026-11-02'])->assertSessionHasErrors('execution');
    $this->actingAs($manager)->get($base.'/ejecucion')->assertOk()->assertDontSee('Añadir tarea');

    app(PhaseEngineService::class)->approveTransition($superadmin, $transition, 'Aprobado por la PMO.');
    $project->refresh();
    $artifacts = $project->closed_phase_snapshots['ejecucion']['artifacts'];

    expect($project->current_phase)->toBe(ProjectPhase::SeguimientoControl)
        ->and($artifacts['tasks']['total'])->toBe(1)
        ->and($artifacts['work'])->toMatchArray(['hours_total' => 4.0, 'cost_total' => 100.0])
        ->and($artifacts['deliverables'][0]['status'])->toBe('aceptado');

    $this->actingAs($manager)->get($base)->assertSee('Resumen de ejecución')->assertSee('1 tareas');

    // En Seguimiento y control se sigue registrando avance real
    $this->actingAs($manager)->post($base.'/ejecucion/horas', ['task_id' => (string) $task->getKey(), 'date' => '2026-11-03', 'hours' => '2', 'cost' => '50', 'member_name' => 'Ana Ruiz'])->assertRedirect();

    // En Cierre y con el proyecto archivado toda escritura es 403
    $project->update(['current_phase' => ProjectPhase::Cierre->value]);
    $this->actingAs($manager)->post($base.'/ejecucion/tareas', ['name' => 'Tarde', 'assignee_name' => 'Ana', 'start_date' => '2026-11-01', 'end_date' => '2026-11-02'])->assertForbidden();
    $project->update(['status' => 'archivado']);
    $this->actingAs($manager)->post($base.'/ejecucion/horas', ['task_id' => (string) $task->getKey(), 'date' => '2026-11-03', 'hours' => '2', 'cost' => '50', 'member_name' => 'Ana'])->assertForbidden();
    $this->actingAs($manager)->get($base.'/ejecucion')->assertOk()->assertSee('Maquetar');
});
