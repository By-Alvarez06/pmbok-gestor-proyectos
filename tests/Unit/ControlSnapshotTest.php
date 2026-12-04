<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectPhase;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Services\ControlSnapshot;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->snapshot = app(ControlSnapshot::class);
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();
    $this->id = (string) $this->project->getKey();
});

it('contribuye a la instantánea de la fase de Seguimiento y control', function (): void {
    expect($this->snapshot->phase())->toBe(ProjectPhase::SeguimientoControl);
});

it('congela un resumen vacío cuando el proyecto no tiene datos de control', function (): void {
    expect($this->snapshot->snapshot($this->project))->toBe([
        'measurement' => null, 'baseline_versions' => [], 'change_requests' => [], 'risks' => [], 'lessons' => [],
    ]);
});

it('congela la última medición, las versiones, los cambios, los riesgos y las lecciones', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
        'scope' => [], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0],
    ]]]]]);
    $id = (string) $project->getKey();
    PerformanceMeasurement::factory()->create(['project_id' => $id, 'cutoff_date' => '2027-02-01', 'cpi' => 0.9, 'spi' => null]);
    PerformanceMeasurement::factory()->create(['project_id' => $id, 'cutoff_date' => '2027-03-01', 'cpi' => 1.1, 'spi' => 0.95, 'cpi_status' => 'verde', 'spi_status' => 'verde']);
    BaselineVersion::factory()->create(['project_id' => $id, 'number' => 2]);
    ChangeRequest::factory()->create(['project_id' => $id, 'status' => ChangeRequestStatus::Aprobada->value, 'decision' => ['at' => '2027-02-10T10:00:00+00:00']]);
    RiskTracking::factory()->create(['project_id' => $id, 'description' => 'Riesgo X']);
    LessonLearned::factory()->create(['project_id' => $id, 'title' => 'Lección Y', 'category' => 'funciono']);
    RiskTracking::factory()->create();

    $data = $this->snapshot->snapshot($project);

    expect($data['measurement'])->toMatchArray(['cutoff_date' => '2027-03-01', 'cpi' => 1.1, 'spi' => 0.95, 'cpi_status' => 'verde'])
        ->and(array_column($data['baseline_versions'], 'number'))->toBe([1, 2])
        ->and($data['baseline_versions'][1]['source'])->toBe('cambio')
        ->and($data['change_requests'])->toHaveCount(1)
        ->and($data['change_requests'][0])->toMatchArray(['status' => 'aprobada', 'decided_at' => '2027-02-10T10:00:00+00:00'])
        ->and($data['risks'])->toBe([['source' => 'nuevo', 'description' => 'Riesgo X', 'status' => 'identificado']])
        ->and($data['lessons'])->toBe([['title' => 'Lección Y', 'category' => 'funciono']]);
});
