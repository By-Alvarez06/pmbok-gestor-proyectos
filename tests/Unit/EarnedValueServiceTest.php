<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\WorkEntry;
use App\Services\EarnedValueService;
use Carbon\CarbonImmutable;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @param  list<array<string, mixed>>  $schedule
 */
function evmProject(array $schedule, float $bac = 10000.0): Project
{
    return Project::factory()->create(['closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
        'approach' => 'predictivo',
        'scope' => [],
        'schedule' => $schedule,
        'cost' => ['items' => [['id' => 'bu1', 'name' => 'Total', 'amount' => $bac]], 'total' => $bac],
    ]]]]]);
}

function evmDay(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date);
}

beforeEach(function (): void {
    $this->service = app(EarnedValueService::class);
});

it('calcula el caso numérico del contrato: BAC 10 000, PV 5 000, EV 4 000, AC 4 500', function (): void {
    $project = evmProject([['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false]]);
    $id = (string) $project->getKey();
    ProjectTask::factory()->create(['project_id' => $id, 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'progress' => 40, 'status' => 'en_curso']);
    WorkEntry::factory()->create(['project_id' => $id, 'date' => '2027-01-04', 'cost' => 4500.0, 'hours' => 10.0]);

    $m = $this->service->measure($project, evmDay('2027-01-05'));

    expect($m)->toMatchArray([
        'baseline_version' => 1, 'bac' => 10000.0, 'pv' => 5000.0, 'ev' => 4000.0, 'ac' => 4500.0,
        'cv' => -500.0, 'sv' => -1000.0, 'cpi' => 0.8889, 'spi' => 0.8,
        'eac' => 11250.0, 'etc' => 6750.0, 'vac' => -1250.0,
        'cpi_status' => 'ambar', 'spi_status' => 'rojo',
    ]);
});

it('pondera PV por la duración de las actividades transcurridas', function (): void {
    $project = evmProject([
        ['id' => 'a1', 'name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false],
        ['id' => 'a2', 'name' => 'B', 'start_date' => '2027-01-11', 'end_date' => '2027-02-09', 'is_milestone' => false],
    ]);

    expect($this->service->measure($project, evmDay('2026-12-31'))['pv'])->toBe(0.0)
        ->and($this->service->measure($project, evmDay('2027-01-10'))['pv'])->toBe(2500.0)
        ->and($this->service->measure($project, evmDay('2027-01-25'))['pv'])->toBe(6250.0)
        ->and($this->service->measure($project, evmDay('2027-02-09'))['pv'])->toBe(10000.0)
        ->and($this->service->measure($project, evmDay('2027-03-01'))['pv'])->toBe(10000.0);
});

it('cuenta un hito como un día de duración', function (): void {
    $project = evmProject([
        ['id' => 'a1', 'name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false],
        ['id' => 'm1', 'name' => 'Entrega', 'start_date' => '2027-01-20', 'end_date' => '2027-01-20', 'is_milestone' => true],
    ]);

    expect($this->service->measure($project, evmDay('2027-01-10'))['pv'])->toBe(round(10000 * 10 / 11, 2))
        ->and($this->service->measure($project, evmDay('2027-01-20'))['pv'])->toBe(10000.0);
});

it('trata una actividad sin fin como de un solo día y un cronograma vacío como PV cero', function (): void {
    $single = evmProject([['id' => 'a1', 'name' => 'A', 'start_date' => '2027-01-05', 'is_milestone' => false]]);
    $empty = evmProject([]);

    expect($this->service->measure($single, evmDay('2027-01-05'))['pv'])->toBe(10000.0)
        ->and($this->service->measure($empty, evmDay('2027-01-05'))['pv'])->toBe(0.0)
        ->and($this->service->measure($empty, evmDay('2027-01-05'))['spi'])->toBeNull();
});

it('deja los índices que dividen entre cero como no calculables', function (): void {
    $project = evmProject([['id' => 'a1', 'name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false]]);

    // Sin costo real: CPI y EAC no calculables; sin avance: EV = 0
    $m = $this->service->measure($project, evmDay('2027-01-05'));
    expect($m['ac'])->toBe(0.0)
        ->and($m['ev'])->toBe(0.0)
        ->and($m['cpi'])->toBeNull()
        ->and($m['cpi_status'])->toBeNull()
        ->and($m['spi'])->toBe(0.0)
        ->and($m['spi_status'])->toBe('rojo')
        ->and($m['eac'])->toBeNull()
        ->and($m['etc'])->toBeNull()
        ->and($m['vac'])->toBeNull();

    // Con costo y sin avance: CPI = 0 pero EAC no calculable
    WorkEntry::factory()->create(['project_id' => (string) $project->getKey(), 'date' => '2027-01-03', 'cost' => 100.0]);
    $m = $this->service->measure($project, evmDay('2027-01-05'));
    expect($m['cpi'])->toBe(0.0)
        ->and($m['cpi_status'])->toBe('rojo')
        ->and($m['eac'])->toBeNull();
});

it('mide solo hasta la fecha de corte', function (): void {
    $project = evmProject([['id' => 'a1', 'name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false]]);
    $id = (string) $project->getKey();
    WorkEntry::factory()->create(['project_id' => $id, 'date' => '2027-01-03', 'cost' => 100.0]);
    WorkEntry::factory()->create(['project_id' => $id, 'date' => '2027-01-08', 'cost' => 250.5]);

    expect($this->service->measure($project, evmDay('2027-01-05'))['ac'])->toBe(100.0)
        ->and($this->service->measure($project, evmDay('2027-01-08'))['ac'])->toBe(350.5);
});

it('devuelve null si el proyecto no tiene línea base', function (): void {
    expect($this->service->measure(Project::factory()->create(), evmDay('2027-01-05')))->toBeNull();
});

it('asigna el semáforo según los umbrales de configuración', function (): void {
    expect($this->service->status('cpi', 1.2))->toBe('verde')
        ->and($this->service->status('cpi', 0.95))->toBe('verde')
        ->and($this->service->status('cpi', 0.9))->toBe('ambar')
        ->and($this->service->status('spi', 0.85))->toBe('ambar')
        ->and($this->service->status('spi', 0.8499))->toBe('rojo')
        ->and($this->service->status('cpi', null))->toBeNull();

    config(['evm.cpi.warning' => 1.0, 'evm.cpi.critical' => 0.9]);
    expect($this->service->status('cpi', 0.97))->toBe('ambar');
});

it('explica cada semáforo en texto con valor y umbrales', function (): void {
    expect($this->service->explain('cpi', 0.8889, 'ambar'))->toBe('CPI 0.89: ámbar (verde desde 0.95, ámbar desde 0.85, rojo por debajo).')
        ->and($this->service->explain('spi', null, null))->toBe('SPI no calculable: falta el valor planificado o el costo real para dividir.')
        ->and($this->service->explain('cpi', null, null))->toBe('CPI no calculable: falta el valor planificado o el costo real para dividir.');
});

it('ignora las actividades sin fecha de inicio válida', function (): void {
    $project = evmProject([
        ['id' => 'a1', 'name' => 'Sin fecha', 'is_milestone' => false],
        ['id' => 'a2', 'name' => 'Fecha rota', 'start_date' => 'no-es-fecha', 'end_date' => '2027-01-10', 'is_milestone' => false],
        ['id' => 'a3', 'name' => 'Válida', 'start_date' => '2027-01-01', 'end_date' => '2027-01-10', 'is_milestone' => false],
    ]);

    expect($this->service->measure($project, evmDay('2027-01-05'))['pv'])->toBe(5000.0);
});
