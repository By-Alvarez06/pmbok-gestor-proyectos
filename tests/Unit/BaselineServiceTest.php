<?php

declare(strict_types=1);

use App\Models\Project;
use App\Services\BaselineService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @return array<string, mixed>
 */
function frozenBaseline(): array
{
    return [
        'planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'hibrido',
            'approach_rationale' => 'Alcance estable.',
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']],
            'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []]],
            'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo', 'amount' => 12000.0]], 'total' => 12000.0],
            'frozen_version' => 3,
        ]]],
    ];
}

it('devuelve null cuando el proyecto no tiene líneas base congeladas', function (): void {
    $service = new BaselineService;
    $project = Project::factory()->create();

    expect($service->current($project))->toBeNull()
        ->and($service->scopeItems($project))->toBe([])
        ->and($service->activities($project))->toBe([]);
});

it('devuelve null si la instantánea de Planificación no contiene línea base', function (): void {
    $project = Project::factory()->create(['closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => null, 'plan' => null]]]]);

    expect((new BaselineService)->current($project))->toBeNull();
});

it('lee la línea base congelada de la instantánea de Planificación', function (): void {
    $service = new BaselineService;
    $project = Project::factory()->create(['closed_phase_snapshots' => frozenBaseline()]);

    expect($service->current($project))->toMatchArray(['approach' => 'hibrido', 'frozen_version' => 3])
        ->and($service->scopeItems($project))->toHaveCount(1)
        ->and($service->scopeItems($project)[0]['name'])->toBe('Portal web')
        ->and($service->activities($project)[0]['id'])->toBe('ac1')
        ->and($service->costTotal($project))->toBe(12000.0);
});

it('no modifica el proyecto al leer la línea base', function (): void {
    $project = Project::factory()->create(['closed_phase_snapshots' => frozenBaseline()]);
    $before = $project->refresh()->closedPhaseSnapshots();

    (new BaselineService)->current($project);

    expect($project->refresh()->closedPhaseSnapshots())->toEqual($before);
});

it('lee el equipo congelado en la instantánea de Planificación', function (): void {
    $service = new BaselineService;
    $snapshots = frozenBaseline();
    $snapshots['planificacion']['artifacts']['plan'] = ['team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora']]];
    $project = Project::factory()->create(['closed_phase_snapshots' => $snapshots]);

    expect($service->team($project))->toHaveCount(1)
        ->and($service->team($project)[0]['name'])->toBe('Ana Ruiz')
        ->and($service->team(Project::factory()->create()))->toBe([]);
});
