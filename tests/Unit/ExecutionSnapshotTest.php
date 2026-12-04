<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\TaskStatus;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\WorkEntry;
use App\Services\ExecutionSnapshot;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->snapshot = app(ExecutionSnapshot::class);
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();
    $this->id = (string) $this->project->getKey();
});

it('contribuye a la instantánea de la fase de Ejecución', function (): void {
    expect($this->snapshot->phase())->toBe(ProjectPhase::Ejecucion);
});

it('congela un resumen en ceros cuando el proyecto no tiene datos de ejecución', function (): void {
    expect($this->snapshot->snapshot($this->project))->toBe([
        'tasks' => ['total' => 0, 'by_status' => ['por_hacer' => 0, 'en_curso' => 0, 'bloqueada' => 0, 'hecha' => 0], 'progress_weighted' => 0.0],
        'work' => ['hours_total' => 0.0, 'cost_total' => 0.0],
        'incidents' => ['total' => 0, 'open' => 0, 'critical_open' => 0],
        'deliverables' => [],
    ]);
});

it('congela tareas, horas, costos, incidentes y entregables con los valores reales', function (): void {
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2027-03-01', 'end_date' => '2027-03-10', 'progress' => 100, 'status' => TaskStatus::Hecha->value]);
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2027-03-01', 'end_date' => '2027-03-30', 'progress' => 50, 'status' => TaskStatus::EnCurso->value]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'hours' => 4.0, 'cost' => 100.0]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'hours' => 2.5, 'cost' => 50.25]);
    Incident::factory()->critical()->create(['project_id' => $this->id]);
    Incident::factory()->create(['project_id' => $this->id, 'status' => 'resuelto']);
    ProjectDeliverable::factory()->accepted()->create(['project_id' => $this->id, 'scope_item_id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']);
    ProjectTask::factory()->create(); // otro proyecto

    $data = $this->snapshot->snapshot($this->project);

    expect($data['tasks'])->toBe(['total' => 2, 'by_status' => ['por_hacer' => 0, 'en_curso' => 1, 'bloqueada' => 0, 'hecha' => 1], 'progress_weighted' => 62.5])
        ->and($data['work'])->toBe(['hours_total' => 6.5, 'cost_total' => 150.25])
        ->and($data['incidents'])->toBe(['total' => 2, 'open' => 1, 'critical_open' => 1])
        ->and($data['deliverables'])->toBe([['scope_item_id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'status' => 'aceptado']]);
});
