<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * Completa los entregables obligatorios activos de la fase actual: los gestionados por el
 * sistema (spec 004) se sincronizan y el resto se marca manualmente como en la spec 003.
 */
function completeCurrentPhaseDeliverables(
    PhaseEngineService $engine,
    User $manager,
    Project $project,
    string $note = 'Completado en prueba',
): void {
    $templates = PhaseDeliverableTemplate::query()
        ->where('phase', $project->current_phase->value)
        ->where('is_active', true)
        ->where('is_required', true)
        ->get();

    foreach ($templates as $template) {
        if (PhaseEngineService::isManaged($template)) {
            $engine->syncManagedDeliverable($project, $template->code, true, $manager, $note, 'prueba');
        } else {
            $engine->toggleDeliverable($manager, $project, $template, true, $note);
        }

        $project->refresh();
    }
}

/**
 * @param  list<array<string, string>>  $scope
 * @return array<string, mixed>
 */
function closureSnapshots(array $scope): array
{
    return ['planificacion' => ['artifacts' => ['baseline' => ['scope' => $scope, 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0]], 'plan' => ['quality' => []]]]];
}

/**
 * Proyecto en Cierre con línea base v1: alcance Portal web y App móvil, cronograma 2026-10-01 a 2026-12-15 y presupuesto 12 000.
 */
function reportProject(): Project
{
    return Project::factory()->inPhase(ProjectPhase::Cierre)->create(['closed_phase_snapshots' => ['planificacion' => ['artifacts' => [
        'baseline' => [
            'scope' => [
                ['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web'],
                ['id' => 'sc2', 'code' => '1.2', 'name' => 'App móvil'],
            ],
            'schedule' => [
                ['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2026-10-01', 'end_date' => '2026-11-15', 'is_milestone' => false],
                ['id' => 'a2', 'name' => 'Pruebas', 'start_date' => '2026-11-16', 'end_date' => '2026-12-15', 'is_milestone' => false],
            ],
            'cost' => ['items' => [['id' => 'bu1', 'name' => 'Total', 'amount' => 12000.0]], 'total' => 12000.0],
        ],
        'plan' => ['quality' => [
            ['id' => 'qu1', 'deliverable' => 'portal web', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Firma del cliente'],
            ['id' => 'qu2', 'deliverable' => 'App móvil', 'criterion' => 'Rendimiento', 'acceptance_criteria' => 'Pruebas de carga'],
            ['id' => 'qu3', 'deliverable' => 'Manual', 'criterion' => 'Revisado', 'acceptance_criteria' => 'Lectura'],
        ]],
    ]]]]);
}
