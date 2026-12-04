<?php

declare(strict_types=1);

use App\Enums\ChangeRequestType;
use App\Models\AuditLog;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\BaselineVersionService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function versionedProject(string $approach = 'hibrido'): Project
{
    return Project::factory()->create(['closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
        'approach' => $approach,
        'approach_rationale' => 'Alcance estable.',
        'scope' => [
            ['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'description' => '', 'priority' => 'alta'],
            ['id' => 'sc2', 'code' => '1.2', 'name' => 'App móvil', 'description' => '', 'priority' => 'media'],
        ],
        'schedule' => [
            ['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []],
            ['id' => 'ac2', 'name' => 'Entrega', 'start_date' => '2027-02-10', 'end_date' => '2027-02-10', 'is_milestone' => true, 'depends_on' => ['ac1']],
        ],
        'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo', 'category' => 'personal', 'amount' => 12000.0]], 'total' => 12000.0],
        'frozen_version' => 3,
    ]]]]]);
}

/**
 * @param  list<array<string, mixed>>  $changes
 */
function changeOf(Project $project, ChangeRequestType $type, array $changes): ChangeRequest
{
    return ChangeRequest::factory()->pending()->create(['project_id' => (string) $project->getKey(), 'type' => $type->value, 'changes' => $changes]);
}

beforeEach(function (): void {
    $this->service = app(BaselineVersionService::class);
    $this->baseline = app(BaselineService::class);
    $this->actor = User::factory()->superadmin()->create();
    $this->project = versionedProject();
});

it('agrega, edita y quita elementos de alcance en una versión nueva y deja la versión 1 intacta', function (): void {
    $initial = $this->baseline->version($this->project, 1);
    $change = changeOf($this->project, ChangeRequestType::Alcance, [
        ['op' => 'add', 'fields' => ['code' => '1.3', 'name' => 'Panel admin', 'priority' => 'baja']],
        ['op' => 'update', 'item_id' => 'sc1', 'fields' => ['name' => 'Portal web público']],
        ['op' => 'remove', 'item_id' => 'sc2'],
    ]);

    $version = $this->service->createFrom($this->project, $change, $this->actor);

    $scope = $this->baseline->scopeItems($this->project);
    expect($version->number)->toBe(2)
        ->and($version->change_request_id)->toBe((string) $change->getKey())
        ->and(array_column($scope, 'name'))->toBe(['Portal web público', 'Panel admin'])
        ->and($scope[0]['code'])->toBe('1.1')
        ->and($scope[1]['id'])->not->toBe('')
        ->and($this->baseline->current($this->project)['version'])->toBe(2)
        ->and($this->baseline->version($this->project, 1))->toEqual($initial)
        ->and(AuditLog::query()->where('action', 'baseline_version.created')->count())->toBe(1);
});

it('cambia las fechas de una actividad y mantiene el fin de un hito igual a su inicio', function (): void {
    $change = changeOf($this->project, ChangeRequestType::Cronograma, [
        ['op' => 'update', 'item_id' => 'ac1', 'fields' => ['start_date' => '2027-01-18', 'end_date' => '2027-02-12']],
        ['op' => 'update', 'item_id' => 'ac2', 'fields' => ['start_date' => '2027-02-15']],
    ]);

    $this->service->createFrom($this->project, $change, $this->actor);
    $schedule = $this->baseline->activities($this->project);

    expect($schedule[0]['start_date'])->toBe('2027-01-18')
        ->and($schedule[0]['end_date'])->toBe('2027-02-12')
        ->and($schedule[1]['start_date'])->toBe('2027-02-15')
        ->and($schedule[1]['end_date'])->toBe('2027-02-15')
        ->and($schedule[1]['depends_on'])->toBe(['ac1']);
});

it('ajusta partidas de costo y recalcula el total', function (): void {
    $change = changeOf($this->project, ChangeRequestType::Costo, [
        ['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => 15000.5]],
        ['op' => 'add', 'fields' => ['name' => 'Licencias', 'category' => 'licencias', 'amount' => 2000]],
    ]);

    $this->service->createFrom($this->project, $change, $this->actor);
    $cost = $this->baseline->current($this->project)['cost'];

    expect($cost['total'])->toBe(17000.5)
        ->and($cost['items'])->toHaveCount(2)
        ->and($cost['items'][0]['amount'])->toBe(15000.5)
        ->and($cost['items'][1]['name'])->toBe('Licencias')
        ->and($this->baseline->costTotal($this->project))->toBe(17000.5)
        ->and($this->baseline->version($this->project, 1)['cost']['total'])->toBe(12000.0);
});

it('numera las versiones de forma consecutiva sobre la vigente', function (): void {
    $this->service->createFrom($this->project, changeOf($this->project, ChangeRequestType::Costo, [['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => 13000]]]), $this->actor);
    $second = $this->service->createFrom($this->project, changeOf($this->project, ChangeRequestType::Costo, [['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => 14000]]]), $this->actor);

    expect($second->number)->toBe(3)
        ->and($this->baseline->version($this->project, 2)['cost']['total'])->toBe(13000.0)
        ->and($this->baseline->current($this->project)['cost']['total'])->toBe(14000.0);
});

it('rechaza cambios inválidos sin crear versión', function (ChangeRequestType $type, array $changes, string $message): void {
    $change = changeOf($this->project, $type, $changes);

    expect(fn () => $this->service->createFrom($this->project, $change, $this->actor))->toThrow(DomainException::class, $message)
        ->and(BaselineVersion::query()->count())->toBe(0);
})->with([
    'monto negativo' => [ChangeRequestType::Costo, [['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => -5]]], 'monto'],
    'partida sin nombre' => [ChangeRequestType::Costo, [['op' => 'add', 'fields' => ['name' => '', 'category' => 'licencias', 'amount' => 10]]], 'nombre'],
    'categoría inválida' => [ChangeRequestType::Costo, [['op' => 'add', 'fields' => ['name' => 'X', 'category' => 'inexistente', 'amount' => 10]]], 'categoría'],
    'fin anterior al inicio' => [ChangeRequestType::Cronograma, [['op' => 'update', 'item_id' => 'ac1', 'fields' => ['start_date' => '2027-03-01', 'end_date' => '2027-02-01']]], 'fin'],
    'fecha inválida' => [ChangeRequestType::Cronograma, [['op' => 'update', 'item_id' => 'ac1', 'fields' => ['start_date' => 'mañana']]], 'fecha'],
    'actividad inexistente' => [ChangeRequestType::Cronograma, [['op' => 'update', 'item_id' => 'zz', 'fields' => ['start_date' => '2027-03-01']]], 'no existe'],
    'elemento inexistente' => [ChangeRequestType::Alcance, [['op' => 'update', 'item_id' => 'zz', 'fields' => ['name' => 'X']]], 'no existe'],
    'alcance sin nombre' => [ChangeRequestType::Alcance, [['op' => 'add', 'fields' => ['code' => '9', 'name' => ' ']]], 'nombre'],
    'operación no permitida' => [ChangeRequestType::Cronograma, [['op' => 'add', 'fields' => ['start_date' => '2027-03-01']]], 'operación'],
    'sin id al quitar' => [ChangeRequestType::Alcance, [['op' => 'remove']], 'elemento'],
]);

it('exige código en enfoque predictivo y prioridad en enfoque ágil', function (): void {
    $predictive = versionedProject('predictivo');
    $agile = versionedProject('agil');

    expect(fn () => $this->service->createFrom($predictive, changeOf($predictive, ChangeRequestType::Alcance, [['op' => 'add', 'fields' => ['name' => 'Nuevo']]]), $this->actor))->toThrow(DomainException::class, 'código')
        ->and(fn () => $this->service->createFrom($agile, changeOf($agile, ChangeRequestType::Alcance, [['op' => 'add', 'fields' => ['name' => 'Nuevo']]]), $this->actor))->toThrow(DomainException::class, 'prioridad');
});

it('no quita un elemento de alcance con entregable presentado o aceptado', function (): void {
    $id = (string) $this->project->getKey();
    ProjectDeliverable::factory()->accepted()->create(['project_id' => $id, 'scope_item_id' => 'sc2']);
    $change = changeOf($this->project, ChangeRequestType::Alcance, [['op' => 'remove', 'item_id' => 'sc2']]);

    expect(fn () => $this->service->createFrom($this->project, $change, $this->actor))->toThrow(DomainException::class, 'entregable')
        ->and(BaselineVersion::query()->count())->toBe(0)
        ->and(ProjectDeliverable::query()->where('project_id', $id)->count())->toBe(1);
});

it('quita el entregable en trabajo junto con su elemento de alcance y lo audita', function (): void {
    $id = (string) $this->project->getKey();
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc2']);
    ProjectDeliverable::factory()->create(['project_id' => $id, 'scope_item_id' => 'sc1']);

    $this->service->createFrom($this->project, changeOf($this->project, ChangeRequestType::Alcance, [['op' => 'remove', 'item_id' => 'sc2']]), $this->actor);

    expect(ProjectDeliverable::query()->where('project_id', $id)->pluck('scope_item_id')->all())->toBe(['sc1'])
        ->and(AuditLog::query()->where('action', 'project_deliverable.removed')->count())->toBe(1);
});

it('falla si el proyecto no tiene línea base', function (): void {
    $project = Project::factory()->create();
    $change = changeOf($project, ChangeRequestType::Costo, [['op' => 'add', 'fields' => ['name' => 'X', 'category' => 'licencias', 'amount' => 1]]]);

    expect(fn () => $this->service->createFrom($project, $change, $this->actor))->toThrow(DomainException::class, 'línea base');
});

it('normaliza un cambio crudo a la forma estructurada', function (): void {
    expect($this->service->normalize(ChangeRequestType::Costo, ['op' => 'update', 'item_id' => 'bu1', 'name' => '', 'amount' => '1500.50', 'foo' => 'x']))
        ->toBe(['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => 1500.5]])
        ->and($this->service->normalize(ChangeRequestType::Cronograma, ['item_id' => 'ac1', 'start_date' => '2027-01-20', 'end_date' => '']))
        ->toBe(['op' => 'update', 'item_id' => 'ac1', 'fields' => ['start_date' => '2027-01-20']])
        ->and($this->service->normalize(ChangeRequestType::Alcance, ['op' => 'add', 'name' => 'Nuevo', 'code' => '2.1', 'priority' => 'alta']))
        ->toBe(['op' => 'add', 'item_id' => null, 'fields' => ['code' => '2.1', 'name' => 'Nuevo', 'priority' => 'alta']]);
});
