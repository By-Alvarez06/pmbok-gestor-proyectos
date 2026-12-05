<?php

declare(strict_types=1);

use App\Enums\IndicatorStatus;
use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\RiskTracking;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMovement;
use App\Models\TrainingSession;
use App\Models\WorkEntry;
use App\Services\EarnedValueService;
use App\Services\ScorecardService;
use Carbon\CarbonImmutable;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function scoredProject(array $extra = []): Project
{
    return Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($extra + ['closed_phase_snapshots' => ['planificacion' => ['artifacts' => [
        'baseline' => [
            'approach' => 'predictivo',
            'scope' => [],
            'schedule' => [
                ['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false],
                ['id' => 'm1', 'name' => 'Hito 1', 'start_date' => '2026-11-05', 'end_date' => '2026-11-05', 'is_milestone' => true],
                ['id' => 'm2', 'name' => 'Hito 2', 'start_date' => '2026-11-09', 'end_date' => '2026-11-09', 'is_milestone' => true],
            ],
            'cost' => ['items' => [], 'total' => 10000.0],
        ],
        'plan' => ['team' => [['id' => 't1', 'name' => 'Ana'], ['id' => 't2', 'name' => 'Luis'], ['id' => 't3', 'name' => 'Eva'], ['id' => 't4', 'name' => 'Pau']]],
    ]]]]);
}

function valueOf(object $scorecard, string $key): ?float
{
    foreach ($scorecard->indicators as $result) {
        if ($result->definition->key === $key) {
            return $result->value;
        }
    }

    return null;
}

function statusOf(object $scorecard, string $key): IndicatorStatus
{
    foreach ($scorecard->indicators as $result) {
        if ($result->definition->key === $key) {
            return $result->status;
        }
    }

    throw new RuntimeException($key);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->now = CarbonImmutable::parse('2026-11-05 12:00:00', 'UTC');
    $this->project = scoredProject();
    $this->id = (string) $this->project->getKey();
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'progress' => 40]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'date' => '2026-11-04', 'cost' => 4500.0]);
});

it('coincide con los cálculos de valor ganado de la spec 008', function (): void {
    $measure = app(EarnedValueService::class)->measure($this->project, $this->now);
    $scorecard = app(ScorecardService::class)->forProject($this->project, $this->now);

    expect(valueOf($scorecard, 'cpi'))->toBe($measure['cpi'])
        ->and(valueOf($scorecard, 'spi'))->toBe($measure['spi'])
        ->and(valueOf($scorecard, 'budget_deviation'))->toBe(5.0)
        ->and(valueOf($scorecard, 'eac_vs_bac'))->toBe(112.5)
        ->and(statusOf($scorecard, 'cpi'))->toBe(IndicatorStatus::Ambar)
        ->and(statusOf($scorecard, 'spi'))->toBe(IndicatorStatus::Rojo)
        ->and(statusOf($scorecard, 'budget_deviation'))->toBe(IndicatorStatus::Verde)
        ->and(statusOf($scorecard, 'eac_vs_bac'))->toBe(IndicatorStatus::Ambar)
        ->and($scorecard->budget)->toMatchArray(['bac' => 10000.0, 'ac' => 4500.0])
        ->and($scorecard->health->value)->toBe('rojo');
});

it('calcula los indicadores de cliente, procesos y aprendizaje desde los registros', function (): void {
    ProjectDeliverable::factory()->accepted()->create(['project_id' => $this->id]);
    ProjectDeliverable::factory()->create(['project_id' => $this->id]);
    Incident::factory()->count(3)->create(['project_id' => $this->id, 'status' => 'abierto']);
    Incident::factory()->create(['project_id' => $this->id, 'status' => 'resuelto']);
    ChangeRequest::factory()->create(['project_id' => $this->id, 'status' => 'aprobada']);
    ChangeRequest::factory()->count(3)->create(['project_id' => $this->id, 'status' => 'rechazada']);
    ChangeRequest::factory()->create(['project_id' => $this->id, 'status' => 'pendiente']);
    RiskTracking::factory()->create(['project_id' => $this->id, 'probability' => 5, 'impact' => 4]);
    RiskTracking::factory()->create(['project_id' => $this->id, 'probability' => 5, 'impact' => 4, 'status' => 'cerrado']);
    RiskTracking::factory()->create(['project_id' => $this->id, 'probability' => 1, 'impact' => 2]);
    ProjectTask::factory()->create(['project_id' => $this->id, 'source_type' => 'activity', 'source_id' => 'm1', 'status' => 'hecha']);
    LessonLearned::factory()->count(2)->create(['project_id' => $this->id]);
    SponsorSatisfaction::query()->create(['project_id' => $this->id, 'date' => '2026-11-01', 'score' => 2]);
    SponsorSatisfaction::query()->create(['project_id' => $this->id, 'date' => '2026-11-03', 'score' => 4]);
    TrainingSession::query()->create(['project_id' => $this->id, 'date' => '2026-11-01', 'description' => 'Curso', 'hours' => 3.5]);
    TrainingSession::query()->create(['project_id' => $this->id, 'date' => '2026-11-02', 'description' => 'Taller', 'hours' => 4.5]);
    TeamMovement::query()->create(['project_id' => $this->id, 'date' => '2026-11-02', 'type' => 'baja', 'person' => 'Ana']);

    $scorecard = app(ScorecardService::class)->forProject($this->project, $this->now);

    expect(valueOf($scorecard, 'deliverables_accepted'))->toBe(50.0)
        ->and(valueOf($scorecard, 'client_incidents_open'))->toBe(3.0)
        ->and(valueOf($scorecard, 'changes_rejected_rate'))->toBe(75.0)
        ->and(valueOf($scorecard, 'high_risks_open'))->toBe(1.0)
        ->and(valueOf($scorecard, 'milestones_met'))->toBe(50.0)
        ->and(valueOf($scorecard, 'lessons_count'))->toBe(2.0)
        ->and(valueOf($scorecard, 'sponsor_satisfaction'))->toBe(4.0)
        ->and(valueOf($scorecard, 'training_hours'))->toBe(8.0)
        ->and(valueOf($scorecard, 'team_turnover'))->toBe(25.0)
        ->and(statusOf($scorecard, 'changes_rejected_rate'))->toBe(IndicatorStatus::Rojo)
        ->and(statusOf($scorecard, 'sponsor_satisfaction'))->toBe(IndicatorStatus::Verde)
        ->and(statusOf($scorecard, 'team_turnover'))->toBe(IndicatorStatus::Ambar);

    $trend = collect($scorecard->indicators)->firstWhere(fn ($r) => $r->definition->key === 'sponsor_satisfaction');
    $training = collect($scorecard->indicators)->firstWhere(fn ($r) => $r->definition->key === 'training_hours');
    expect($trend->trend)->toBe('Mejora')->and($training->series)->toHaveCount(2)->and($training->series[1]['value'])->toBe(8.0);
});

it('marca «Sin datos» sin línea base, sin registros y antes de la ejecución', function (): void {
    $bare = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();
    $scorecard = app(ScorecardService::class)->forProject($bare, $this->now);

    expect(statusOf($scorecard, 'cpi'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($scorecard, 'deliverables_accepted'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($scorecard, 'milestones_met'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($scorecard, 'changes_rejected_rate'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($scorecard, 'team_turnover'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($scorecard, 'training_hours'))->toBe(IndicatorStatus::SinDatos)
        ->and($scorecard->budget)->toBeNull()
        ->and($scorecard->score())->not->toBeNull();

    $early = Project::factory()->create();
    LessonLearned::factory()->create(['project_id' => (string) $early->getKey()]);
    $early = app(ScorecardService::class)->forProject($early, $this->now);

    expect(statusOf($early, 'lessons_count'))->toBe(IndicatorStatus::SinDatos)
        ->and(statusOf($early, 'sponsor_satisfaction'))->toBe(IndicatorStatus::SinDatos);
});

it('construye la tendencia desde las mediciones guardadas', function (): void {
    PerformanceMeasurement::factory()->create(['project_id' => $this->id, 'cutoff_date' => '2026-11-01', 'cpi' => 0.80, 'spi' => 0.9, 'ev' => 3000.0, 'ac' => 4000.0, 'bac' => 10000.0, 'eac' => 12500.0]);
    PerformanceMeasurement::factory()->create(['project_id' => $this->id, 'cutoff_date' => '2026-11-04', 'cpi' => 0.92, 'spi' => 0.9, 'ev' => 4000.0, 'ac' => 4300.0, 'bac' => 10000.0, 'eac' => 10800.0]);

    $scorecard = app(ScorecardService::class)->forProject($this->project, $this->now);
    $byKey = fn (string $key) => collect($scorecard->indicators)->firstWhere(fn ($r) => $r->definition->key === $key);

    expect($byKey('cpi')->trend)->toBe('Mejora')
        ->and($byKey('cpi')->series)->toHaveCount(2)
        ->and($byKey('spi')->trend)->toBe('Estable')
        ->and($byKey('budget_deviation')->trend)->toBe('Mejora')
        ->and($byKey('eac_vs_bac')->trend)->toBe('Mejora')
        ->and($byKey('lessons_count')->trend)->toBe('Sin historial suficiente');
});

it('muestra al proyecto archivado con salud archivada', function (): void {
    $archived = Project::factory()->archived()->create();

    expect(app(ScorecardService::class)->forProject($archived, $this->now)->health->value)->toBe('archivado');
});

it('trata el equipo vacío usando altas y bajas como base y puntúa solo indicadores con dato', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();
    $id = (string) $project->getKey();
    TeamMovement::query()->create(['project_id' => $id, 'date' => '2026-11-01', 'type' => 'alta', 'person' => 'A']);
    TeamMovement::query()->create(['project_id' => $id, 'date' => '2026-11-02', 'type' => 'baja', 'person' => 'B']);

    expect(valueOf(app(ScorecardService::class)->forProject($project, $this->now), 'team_turnover'))->toBe(50.0);
});
