<?php

declare(strict_types=1);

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
