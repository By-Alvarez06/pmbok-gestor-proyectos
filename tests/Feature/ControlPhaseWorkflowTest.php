<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('lleva un proyecto de Seguimiento y control a Cierre con datos reales y congela el resumen', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'hibrido',
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'description' => '', 'priority' => 'alta']],
            'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false, 'depends_on' => []]],
            'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo', 'category' => 'personal', 'amount' => 12000.0]], 'total' => 12000.0],
        ]]]],
    ]);
    $base = '/proyectos/'.$project->getKey();

    // Sin datos de control no se puede solicitar el paso
    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Intento prematuro de cerrar.'])->assertSessionHasErrors('transition');

    $this->actingAs($manager)->post($base.'/seguimiento/mediciones', ['cutoff_date' => '2026-11-05'])->assertRedirect();
    $this->actingAs($manager)->post($base.'/seguimiento/lecciones', ['title' => 'Revisiones semanales', 'description' => 'Evitaron retrabajo.', 'category' => 'funciono'])->assertRedirect();
    $this->actingAs($manager)->get($base.'/seguimiento/riesgos')->assertOk();
    $this->actingAs($manager)->post($base.'/seguimiento/cambios', [
        'type' => 'costo', 'title' => 'Más presupuesto', 'description' => 'Más horas.', 'justification' => 'Creció el alcance.',
        'impact_scope' => 'Ninguno.', 'impact_schedule' => 'Ninguno.', 'impact_cost' => 'Sube 3 000.',
    ]);
    $change = ChangeRequest::query()->firstOrFail();
    $this->actingAs($manager)->post($base.'/seguimiento/cambios/'.$change->getKey().'/items', ['op' => 'update', 'item_id' => 'bu1', 'amount' => '15000']);
    $this->actingAs($manager)->patch($base.'/seguimiento/cambios/'.$change->getKey().'/enviar');

    // Con una solicitud de cambio pendiente aún no se puede cerrar la fase
    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Intento con un cambio sin decidir.'])->assertSessionHasErrors('transition');

    $this->actingAs($superadmin)->patch($base.'/seguimiento/cambios/'.$change->getKey().'/decision', ['decision' => 'aprobada', 'note' => 'Aprobado.'])->assertRedirect();
    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Seguimiento completo, pasamos al cierre.'])->assertSessionHasNoErrors();
    $transition = PhaseTransition::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    // Con la solicitud de paso pendiente el control queda en solo lectura
    $this->actingAs($manager)->from($base.'/seguimiento/lecciones')->post($base.'/seguimiento/lecciones', ['title' => 'Otra', 'description' => 'x', 'category' => 'funciono'])->assertSessionHasErrors('control');
    $this->actingAs($manager)->get($base.'/seguimiento')->assertOk()->assertSee('solicitud de paso de fase pendiente');

    app(PhaseEngineService::class)->approveTransition($superadmin, $transition, 'Aprobado por la PMO.');
    $project->refresh();
    $artifacts = $project->closed_phase_snapshots['seguimiento_control']['artifacts'];

    expect($project->current_phase)->toBe(ProjectPhase::Cierre)
        ->and($artifacts['measurement']['cutoff_date'])->toBe('2026-11-05')
        ->and(array_column($artifacts['baseline_versions'], 'number'))->toBe([1, 2])
        ->and($artifacts['change_requests'][0]['status'])->toBe('aprobada')
        ->and($artifacts['lessons'])->toBe([['title' => 'Revisiones semanales', 'category' => 'funciono']]);

    $this->actingAs($manager)->get($base)->assertSee('Resumen de seguimiento y control')->assertSee('2 versiones de línea base')->assertSee('1 lecciones');

    // En Cierre las escrituras de control son 403; las lecciones se mantienen (spec 009) hasta archivar
    $this->actingAs($manager)->post($base.'/seguimiento/mediciones', ['cutoff_date' => '2026-11-06'])->assertForbidden();
    $this->actingAs($manager)->post($base.'/seguimiento/lecciones', ['title' => 'Tarde', 'description' => 'x', 'category' => 'funciono'])->assertRedirect();
    $project->update(['status' => 'archivado']);
    $this->actingAs($manager)->post($base.'/seguimiento/lecciones', ['title' => 'Archivada', 'description' => 'x', 'category' => 'funciono'])->assertForbidden();
    $this->actingAs($manager)->post($base.'/seguimiento/cambios', ['type' => 'costo', 'title' => 'T', 'description' => 'd', 'justification' => 'j'])->assertForbidden();
    $this->actingAs($manager)->get($base.'/seguimiento')->assertOk()->assertSee('solo lectura');
});
