<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectTask;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('recalcula los entregables de Ejecución desde los datos reales, es idempotente y no toca otras fases', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $states = [];
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Ejecucion->value)->get() as $template) {
        $states[(string) $template->getKey()] = ['completed' => true, 'evidence_note' => 'Manual', 'completed_by_name' => 'Gerente'];
    }
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['deliverable_states' => $states]);
    $other = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['deliverable_states' => $states]);
    ProjectTask::factory()->create(['project_id' => (string) $project->getKey()]);

    $migration = require database_path('migrations/2026_12_06_000014_recalculate_execution_deliverables.php');
    $migration->up();
    $migration->up();
    $migration->down();

    $completed = static fn (string $code): bool => (bool) $project->refresh()->deliverableStates()[(string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey()]['completed'];
    expect($completed('eje-seguimiento-tareas'))->toBeTrue()
        ->and($completed('eje-horas-costos-reales'))->toBeFalse()
        ->and($completed('eje-incidentes-aceptacion'))->toBeFalse()
        ->and($other->refresh()->deliverableStates())->toBe($states);
});
