<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

function runInitiationMigration(): void
{
    $migration = require database_path('migrations/2026_12_04_000010_recalculate_initiation_deliverables.php');
    $migration->up();
}

/**
 * @return array<string, array<string, mixed>>
 */
function manualInitiationStates(): array
{
    $states = [];
    foreach (PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Inicio->value)->get() as $template) {
        $states[(string) $template->getKey()] = ['completed' => true, 'evidence_note' => 'Marcado a mano', 'completed_by_name' => 'Gerente'];
    }

    return $states;
}

it('recalcula los entregables de Inicio sin tocar otras fases y es idempotente', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $inicio = Project::factory()->create(['deliverable_states' => manualInitiationStates()]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['deliverable_states' => manualInitiationStates()]);

    runInitiationMigration();
    $auditCount = AuditLog::query()->where('action', 'project.deliverable_synced')->count();
    runInitiationMigration();

    expect(collect($inicio->refresh()->deliverableStates())->pluck('completed')->unique()->all())->toBe([false])
        ->and($planning->refresh()->deliverableStates())->toBe(manualInitiationStates())
        ->and($auditCount)->toBe(3)
        ->and(AuditLog::query()->where('action', 'project.deliverable_synced')->count())->toBe(3);
});
