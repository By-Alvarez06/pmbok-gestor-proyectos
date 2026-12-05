<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\ClosureReport;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('recalcula los entregables de Cierre desde los datos reales, es idempotente y no toca otras fases', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $states = [];
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Cierre->value)->get() as $template) {
        $states[(string) $template->getKey()] = ['completed' => true, 'evidence_note' => 'Manual', 'completed_by_name' => 'Gerente'];
    }
    $project = Project::factory()->inPhase(ProjectPhase::Cierre)->create(['deliverable_states' => $states]);
    $other = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['deliverable_states' => $states]);
    ClosureReport::factory()->create(['project_id' => (string) $project->getKey()]);

    $migration = require database_path('migrations/2026_12_08_000018_recalculate_closure_deliverables.php');
    $migration->up();
    $migration->up();
    $migration->down();

    $completed = static fn (string $code): bool => (bool) $project->refresh()->deliverableStates()[(string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey()]['completed'];
    expect($completed('cie-aceptacion-informe-final'))->toBeTrue()
        ->and($completed('cie-lecciones-aprendidas'))->toBeFalse()
        ->and($other->refresh()->deliverableStates())->toBe($states);
});
