<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\WorkEntry;
use App\Services\ExecutionMetricsService;
use Carbon\CarbonImmutable;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->metrics = new ExecutionMetricsService;
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();
    $this->id = (string) $this->project->getKey();
});

/**
 * @param  list<array{date: string, progress: int}>  $history
 */
function metricTask(string $projectId, string $start, string $end, int $progress, array $history = [], TaskStatus $status = TaskStatus::EnCurso): ProjectTask
{
    return ProjectTask::factory()->create([
        'project_id' => $projectId,
        'start_date' => $start,
        'end_date' => $end,
        'progress' => $progress,
        'status' => $status->value,
        'progress_history' => $history,
    ]);
}

it('devuelve ceros en un proyecto sin datos', function (): void {
    expect($this->metrics->totals($this->project))->toBe(['hours' => 0.0, 'cost' => 0.0])
        ->and($this->metrics->totalsByTask($this->project))->toBe([])
        ->and($this->metrics->weightedProgress($this->project))->toBe(0.0)
        ->and($this->metrics->actualCostTo($this->project, CarbonImmutable::parse('2027-12-31')))->toBe(0.0)
        ->and($this->metrics->taskCounts($this->project))->toBe(['por_hacer' => 0, 'en_curso' => 0, 'bloqueada' => 0, 'hecha' => 0]);
});

it('pondera el avance por la duración planificada y cuenta las tareas sin avance', function (): void {
    metricTask($this->id, '2027-03-01', '2027-03-10', 100, status: TaskStatus::Hecha);
    metricTask($this->id, '2027-03-01', '2027-03-30', 50);
    metricTask($this->id, '2027-03-01', '2027-03-10', 0);

    // (100×10 + 50×30 + 0×10) / (10 + 30 + 10) = 50
    expect($this->metrics->weightedProgress($this->project))->toBe(50.0);
});

it('calcula el caso numérico de 62,5 % con dos tareas', function (): void {
    metricTask($this->id, '2027-03-01', '2027-03-10', 100, status: TaskStatus::Hecha);
    metricTask($this->id, '2027-03-01', '2027-03-30', 50);

    expect($this->metrics->weightedProgress($this->project))->toBe(62.5);
});

it('calcula el avance ponderado a una fecha con el historial de cada tarea', function (): void {
    metricTask($this->id, '2027-03-01', '2027-03-10', 100, [['date' => '2027-03-05', 'progress' => 20], ['date' => '2027-03-12', 'progress' => 100]], TaskStatus::Hecha);
    metricTask($this->id, '2027-03-01', '2027-03-30', 50, [['date' => '2027-03-08', 'progress' => 50]]);

    $at = fn (string $date): float => $this->metrics->weightedProgressAt($this->project, CarbonImmutable::parse($date));

    expect($at('2027-03-04'))->toBe(0.0)
        ->and($at('2027-03-06'))->toBe(5.0)     // (20×10 + 0×30) / 40
        ->and($at('2027-03-09'))->toBe(42.5)    // (20×10 + 50×30) / 40
        ->and($at('2027-03-12'))->toBe(62.5);   // (100×10 + 50×30) / 40
});

it('usa el avance actual como respaldo cuando una tarea no tiene historial', function (): void {
    metricTask($this->id, '2027-03-01', '2027-03-10', 40);

    expect($this->metrics->weightedProgressAt($this->project, CarbonImmutable::parse('2027-03-02')))->toBe(40.0);
});

it('acumula el costo real hasta una fecha', function (): void {
    WorkEntry::factory()->create(['project_id' => $this->id, 'date' => '2027-03-01', 'hours' => 4.0, 'cost' => 100.0]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'date' => '2027-03-05', 'hours' => 6.5, 'cost' => 250.5]);
    WorkEntry::factory()->create(); // otro proyecto

    $at = fn (string $date): float => $this->metrics->actualCostTo($this->project, CarbonImmutable::parse($date));

    expect($at('2027-02-28'))->toBe(0.0)
        ->and($at('2027-03-01'))->toBe(100.0)
        ->and($at('2027-03-03'))->toBe(100.0)
        ->and($at('2027-03-05'))->toBe(350.5);
});

it('suma horas y costo por proyecto y por tarea', function (): void {
    WorkEntry::factory()->create(['project_id' => $this->id, 'task_id' => 't1', 'hours' => 4.0, 'cost' => 100.0]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'task_id' => 't1', 'hours' => 2.5, 'cost' => 50.25]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'task_id' => 't2', 'hours' => 1.0, 'cost' => 10.0]);

    expect($this->metrics->totals($this->project))->toBe(['hours' => 7.5, 'cost' => 160.25])
        ->and($this->metrics->totalsByTask($this->project))->toBe([
            't1' => ['hours' => 6.5, 'cost' => 150.25],
            't2' => ['hours' => 1.0, 'cost' => 10.0],
        ]);
});

it('cuenta las tareas por estado', function (): void {
    metricTask($this->id, '2027-03-01', '2027-03-02', 0, status: TaskStatus::PorHacer);
    metricTask($this->id, '2027-03-01', '2027-03-02', 10);
    metricTask($this->id, '2027-03-01', '2027-03-02', 20);
    metricTask($this->id, '2027-03-01', '2027-03-02', 100, status: TaskStatus::Hecha);

    expect($this->metrics->taskCounts($this->project))->toBe(['por_hacer' => 1, 'en_curso' => 2, 'bloqueada' => 0, 'hecha' => 1]);
});
