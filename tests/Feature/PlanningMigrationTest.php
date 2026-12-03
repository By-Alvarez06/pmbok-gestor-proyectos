<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectPlan;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('recalcula los entregables de Planificación desde el plan y es idempotente', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $states = [];
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Planificacion->value)->get() as $template) {
        $states[(string) $template->getKey()] = ['completed' => true, 'evidence_note' => 'Manual', 'completed_by_name' => 'Gerente'];
    }
    $project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['deliverable_states' => $states]);
    $other = Project::factory()->create(['deliverable_states' => $states]);
    ProjectPlan::factory()->complete()->create(['project_id' => (string) $project->getKey()]);

    $migration = require database_path('migrations/2026_12_05_000012_recalculate_planning_deliverables.php');
    $migration->up();
    $migration->up();
    $migration->down();

    $done = collect($project->refresh()->deliverableStates())->pluck('completed');
    expect($done->count())->toBeGreaterThan(0)
        ->and($other->refresh()->deliverableStates())->toBe($states);
});
