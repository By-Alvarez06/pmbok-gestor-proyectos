<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\PlanningSnapshot;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('lleva un proyecto de Planificación a Ejecución con el plan completo y congela las líneas base', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $manager->getKey()]);
    $base = '/proyectos/'.$project->getKey();
    $template = PhaseDeliverableTemplate::query()->where('code', 'pla-enfoque-desarrollo')->firstOrFail();

    $this->actingAs($manager)->patch($base.'/entregables/'.$template->getKey(), ['completed' => '1'])->assertSessionHasErrors('transition');

    ProjectPlan::factory()->complete()->create(['project_id' => (string) $project->getKey()]);
    $this->actingAs($manager)->put($base.'/planificacion/enfoque', ['approach' => 'hibrido', 'approach_rationale' => 'Mezcla de alcance estable y cambiante'])->assertRedirect();

    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Plan completo, pasamos a ejecutar.'])->assertSessionHasNoErrors();
    $transition = PhaseTransition::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)->from($base.'/planificacion/equipo')->post($base.'/planificacion/equipo', ['name' => 'Otro', 'role' => 'Dev'])->assertSessionHasErrors('plan');

    app(PhaseEngineService::class)->approveTransition($superadmin, $transition, 'Aprobado por la PMO.');
    $project->refresh();
    $artifacts = $project->closed_phase_snapshots['planificacion']['artifacts'];

    expect($project->current_phase)->toBe(ProjectPhase::Ejecucion)
        ->and($artifacts['baseline']['approach'])->toBe('hibrido')
        ->and($artifacts['baseline']['cost']['total'])->toBeGreaterThan(0)
        ->and($artifacts['plan'])->toHaveKeys(['team', 'raci', 'risks', 'communications', 'quality']);

    $this->actingAs($manager)->get($base)->assertSee('Líneas base congeladas');
    $this->actingAs($manager)->post($base.'/planificacion/equipo', ['name' => 'Otro', 'role' => 'Dev'])->assertForbidden();
});

it('congela un snapshot vacío si el proyecto no tiene plan', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create();

    expect((new PlanningSnapshot)->snapshot($project))->toBe(['baseline' => null, 'plan' => null]);
});
