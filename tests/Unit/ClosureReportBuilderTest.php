<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Models\BaselineVersion;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\WorkEntry;
use App\Services\ClosureReportBuilder;
use Carbon\CarbonImmutable;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->builder = app(ClosureReportBuilder::class);
    $this->today = CarbonImmutable::parse('2026-12-30');
});

it('compara costo y cronograma con los casos numéricos del contrato', function (): void {
    $project = reportProject();
    $id = (string) $project->getKey();
    BaselineVersion::factory()->create([
        'project_id' => $id, 'number' => 2,
        'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web'], ['id' => 'sc2', 'code' => '1.2', 'name' => 'App móvil']],
        'schedule' => [['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2026-10-01', 'end_date' => '2026-12-15', 'is_milestone' => false]],
        'cost' => ['items' => [], 'total' => 15000.0],
    ]);
    ProjectTask::factory()->create(['project_id' => $id, 'start_date' => '2026-10-01', 'end_date' => '2026-12-22', 'progress' => 100, 'status' => 'hecha', 'progress_history' => []]);
    WorkEntry::factory()->create(['project_id' => $id, 'date' => '2026-11-20', 'cost' => 14000.0, 'hours' => 100.0]);

    $report = $this->builder->build($project, $this->today);

    expect($report['baseline_version'])->toBe(2)
        ->and($report['cost'])->toBe(['original_budget' => 12000.0, 'current_budget' => 15000.0, 'actual_cost' => 14000.0, 'variance' => 1000.0, 'cpi' => 1.0714])
        ->and($report['schedule'])->toBe(['planned_start' => '2026-10-01', 'planned_end' => '2026-12-15', 'actual_start' => '2026-10-01', 'actual_end' => '2026-12-22', 'variance_days' => 7]);
});

it('marca alcance entregado, agregado y quitado frente a la versión 1', function (): void {
    $project = reportProject();
    $id = (string) $project->getKey();
    BaselineVersion::factory()->create([
        'project_id' => $id, 'number' => 2,
        'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web'], ['id' => 'sc3', 'code' => '1.3', 'name' => 'Reportes']],
        'schedule' => [], 'cost' => ['items' => [], 'total' => 12000.0],
    ]);
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc1', 'name' => 'Portal web', 'status' => DeliverableAcceptanceStatus::Aceptado->value]);
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc3', 'name' => 'Reportes', 'status' => DeliverableAcceptanceStatus::Presentado->value]);

    $scope = $this->builder->build($project, $this->today)['scope'];

    expect($scope['planned'])->toBe(2)
        ->and($scope['delivered'])->toBe(1)
        ->and($scope['items'])->toBe([
            ['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'accepted' => true, 'change' => null],
            ['id' => 'sc3', 'code' => '1.3', 'name' => 'Reportes', 'accepted' => false, 'change' => 'agregado'],
        ])
        ->and($scope['removed'])->toBe([['id' => 'sc2', 'name' => 'App móvil']]);
});

it('empareja la calidad con el entregable: cumplido, no cumplido o sin entregable', function (): void {
    $project = reportProject();
    $id = (string) $project->getKey();
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc1', 'name' => 'Portal web', 'status' => DeliverableAcceptanceStatus::Aceptado->value]);
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc2', 'name' => 'App móvil', 'status' => DeliverableAcceptanceStatus::EnTrabajo->value]);

    $quality = $this->builder->build($project, $this->today)['quality'];

    expect(array_column($quality, 'result'))->toBe(['cumplido', 'no_cumplido', 'sin_entregable'])
        ->and($quality[0])->toBe(['deliverable' => 'portal web', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Firma del cliente', 'result' => 'cumplido']);
});

it('lista el historial de versiones de la línea base', function (): void {
    $project = reportProject();
    BaselineVersion::factory()->create(['project_id' => (string) $project->getKey(), 'number' => 2, 'change_request_id' => 'cr1', 'scope' => [], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0]]);

    $versions = $this->builder->build($project, $this->today)['versions'];

    expect(array_column($versions, 'number'))->toBe([1, 2])
        ->and($versions[0]['source'])->toBe('planificacion')
        ->and($versions[1]['change_request_id'])->toBe('cr1');
});

it('muestra «sin datos» sin tareas y deja el CPI nulo sin costo real', function (): void {
    $report = $this->builder->build(reportProject(), $this->today);

    expect($report['schedule'])->toBeNull()
        ->and($report['cost']['actual_cost'])->toBe(0.0)
        ->and($report['cost']['cpi'])->toBeNull()
        ->and($report['cost']['variance'])->toBe(12000.0);
});

it('devuelve secciones vacías cuando el proyecto no tiene línea base', function (): void {
    $report = $this->builder->build(Project::factory()->inPhase(ProjectPhase::Cierre)->create(), $this->today);

    expect($report['baseline_version'])->toBeNull()
        ->and($report['scope'])->toBe(['planned' => 0, 'delivered' => 0, 'items' => [], 'removed' => []])
        ->and($report['schedule'])->toBeNull()
        ->and($report['cost'])->toBeNull()
        ->and($report['quality'])->toBe([])
        ->and($report['versions'])->toBe([]);
});
