<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\Incident;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\ExecutionDeliverableSync;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

const EXECUTION_CODES = ['eje-seguimiento-tareas', 'eje-horas-costos-reales', 'eje-incidentes-aceptacion'];

/**
 * @return array<string, bool>
 */
function executionStates(Project $project): array
{
    $states = $project->refresh()->deliverableStates();
    $result = [];
    foreach (EXECUTION_CODES as $code) {
        $id = (string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey();
        $result[$code] = (bool) ($states[$id]['completed'] ?? false);
    }

    return $result;
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->sync = app(ExecutionDeliverableSync::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
});

it('deja los tres entregables pendientes sin datos', function (): void {
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(executionStates($this->project))->each->toBeFalse();
});

it('completa seguimiento de tareas y horas y costos con datos reales y es idempotente', function (): void {
    ProjectTask::factory()->create(['project_id' => $this->id]);
    WorkEntry::factory()->create(['project_id' => $this->id]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(executionStates($this->project))->toBe([
        'eje-seguimiento-tareas' => true,
        'eje-horas-costos-reales' => true,
        'eje-incidentes-aceptacion' => false,
    ]);
});

it('exige un entregable aceptado y ningún incidente crítico abierto para la aceptación', function (): void {
    ProjectDeliverable::factory()->accepted()->create(['project_id' => $this->id]);
    $critical = Incident::factory()->critical()->create(['project_id' => $this->id]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    expect(executionStates($this->project)['eje-incidentes-aceptacion'])->toBeFalse();

    $critical->update(['status' => 'resuelto']);
    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    expect(executionStates($this->project)['eje-incidentes-aceptacion'])->toBeTrue();
});

it('un incidente no crítico abierto no bloquea y sin aceptados no se completa', function (): void {
    Incident::factory()->create(['project_id' => $this->id]);
    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    expect(executionStates($this->project)['eje-incidentes-aceptacion'])->toBeFalse();

    ProjectDeliverable::factory()->accepted()->create(['project_id' => $this->id]);
    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    expect(executionStates($this->project)['eje-incidentes-aceptacion'])->toBeTrue();
});

it('desmarca el entregable si se borran los datos', function (): void {
    $task = ProjectTask::factory()->create(['project_id' => $this->id]);
    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    $task->delete();
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(executionStates($this->project)['eje-seguimiento-tareas'])->toBeFalse();
});

it('solo recalcula mientras el proyecto está en Ejecución', function (): void {
    $control = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['manager_id' => (string) $this->manager->getKey()]);
    ProjectTask::factory()->create(['project_id' => (string) $control->getKey()]);

    $this->sync->recalculate($control, $this->manager, 'prueba');

    expect($control->refresh()->deliverableStates())->toBe([]);
});
