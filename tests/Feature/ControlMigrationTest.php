<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\RiskTracking;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('recalcula los entregables de Seguimiento y control desde los datos reales, es idempotente y no toca otras fases', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $states = [];
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::SeguimientoControl->value)->get() as $template) {
        $states[(string) $template->getKey()] = ['completed' => true, 'evidence_note' => 'Manual', 'completed_by_name' => 'Gerente'];
    }
    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['deliverable_states' => $states]);
    $other = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['deliverable_states' => $states]);
    $id = (string) $project->getKey();
    PerformanceMeasurement::factory()->create(['project_id' => $id]);
    LessonLearned::factory()->create(['project_id' => $id]);
    RiskTracking::factory()->create(['project_id' => $id]);

    $migration = require database_path('migrations/2026_12_07_000016_recalculate_control_deliverables.php');
    $migration->up();
    $migration->up();
    $migration->down();

    $completed = static fn (string $code): bool => (bool) $project->refresh()->deliverableStates()[(string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey()]['completed'];
    expect($completed('seg-valor-ganado-semaforos'))->toBeTrue()
        ->and($completed('seg-riesgos-cambios-lecciones'))->toBeTrue()
        ->and($other->refresh()->deliverableStates())->toBe($states);

    PerformanceMeasurement::query()->delete();
    $migration->up();
    expect($completed('seg-valor-ganado-semaforos'))->toBeFalse();
});
