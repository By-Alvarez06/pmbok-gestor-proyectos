<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\PlanningDeliverableSync;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

const PLANNING_CODES = ['pla-enfoque-desarrollo', 'pla-alcance-edt-backlog', 'pla-cronograma-presupuesto', 'pla-raci-riesgos-comunicaciones', 'pla-criterios-calidad'];

/**
 * @return array<string, bool>
 */
function planningStates(Project $project): array
{
    $states = $project->refresh()->deliverableStates();
    $result = [];
    foreach (PLANNING_CODES as $code) {
        $id = (string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey();
        $result[$code] = (bool) ($states[$id]['completed'] ?? false);
    }

    return $result;
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->sync = app(PlanningDeliverableSync::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
});

it('deja los cinco entregables pendientes sin plan', function (): void {
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(planningStates($this->project))->each->toBeFalse();
});

it('completa los cinco entregables con un plan completo y es idempotente', function (): void {
    ProjectPlan::factory()->complete()->create(['project_id' => (string) $this->project->getKey()]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(planningStates($this->project))->each->toBeTrue();
});

it('exige justificación del enfoque y no completa calidad si no hay criterios', function (): void {
    ProjectPlan::factory()->complete()->create(['project_id' => (string) $this->project->getKey(), 'approach_rationale' => '  ', 'quality' => []]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(planningStates($this->project))->toMatchArray([
        'pla-enfoque-desarrollo' => false,
        'pla-alcance-edt-backlog' => true,
        'pla-criterios-calidad' => false,
    ]);
});

it('no toca proyectos fuera de Planificación ni archivados', function (): void {
    ProjectPlan::factory()->complete()->create(['project_id' => (string) $this->project->getKey()]);
    $this->project->update(['current_phase' => ProjectPhase::Ejecucion->value]);
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect($this->project->refresh()->deliverableStates())->toBe([]);
});
