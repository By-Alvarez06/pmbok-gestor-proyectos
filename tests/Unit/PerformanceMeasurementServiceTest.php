<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PerformanceMeasurement;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\PerformanceMeasurementService;
use Carbon\CarbonImmutable;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function controlProject(User $manager, ProjectPhase $phase = ProjectPhase::SeguimientoControl): Project
{
    return Project::factory()->inPhase($phase)->create([
        'manager_id' => (string) $manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'predictivo',
            'scope' => [],
            'schedule' => [['id' => 'a1', 'name' => 'A', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false]],
            'cost' => ['items' => [], 'total' => 10000.0],
        ]]]],
    ]);
}

function measurementAccepted(Project $project): bool
{
    $template = PhaseDeliverableTemplate::query()->where('code', 'seg-valor-ganado-semaforos')->firstOrFail();

    return (bool) ($project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(PerformanceMeasurementService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = controlProject($this->manager);
});

it('guarda la medición con los valores calculados y la versión de línea base usada', function (): void {
    $id = (string) $this->project->getKey();
    ProjectTask::factory()->create(['project_id' => $id, 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'progress' => 40]);
    WorkEntry::factory()->create(['project_id' => $id, 'date' => '2026-11-04', 'cost' => 4500.0]);

    $measurement = $this->service->record($this->manager, $this->project, CarbonImmutable::parse('2026-11-05'), '127.0.0.1');

    expect($measurement->cutoff_date)->toBe('2026-11-05')
        ->and($measurement->baseline_version)->toBe(1)
        ->and($measurement->bac)->toBe(10000.0)
        ->and($measurement->pv)->toBe(5000.0)
        ->and($measurement->ev)->toBe(4000.0)
        ->and($measurement->cpi)->toBe(0.8889)
        ->and($measurement->cpi_status)->toBe('ambar')
        ->and($measurement->created_by)->toBe((string) $this->manager->getKey())
        ->and(AuditLog::query()->where('action', 'performance_measurement.recorded')->where('entity_type', 'performance_measurement')->count())->toBe(1);
});

it('completa seg-valor-ganado-semaforos al guardar la primera medición', function (): void {
    expect(measurementAccepted($this->project))->toBeFalse();

    $this->service->record($this->manager, $this->project, CarbonImmutable::parse('2026-11-05'));

    expect(measurementAccepted($this->project))->toBeTrue();
});

it('rechaza fechas futuras y proyectos sin línea base', function (): void {
    expect(fn () => $this->service->record($this->manager, $this->project, CarbonImmutable::tomorrow()))->toThrow(DomainException::class, 'futura');

    $noBaseline = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->record($this->manager, $noBaseline, CarbonImmutable::parse('2026-11-05')))->toThrow(DomainException::class, 'línea base');
});

it('lista las mediciones de la más reciente a la más antigua y entrega la última', function (): void {
    $id = (string) $this->project->getKey();
    PerformanceMeasurement::factory()->create(['project_id' => $id, 'cutoff_date' => '2026-11-03']);
    PerformanceMeasurement::factory()->create(['project_id' => $id, 'cutoff_date' => '2026-11-09']);
    PerformanceMeasurement::factory()->create(['cutoff_date' => '2026-11-20']); // otro proyecto

    expect(array_map(static fn (PerformanceMeasurement $m): string => $m->cutoff_date, $this->service->list($this->project)))->toBe(['2026-11-09', '2026-11-03'])
        ->and($this->service->latest($this->project)?->cutoff_date)->toBe('2026-11-09')
        ->and($this->service->latest(controlProject($this->manager)))->toBeNull();
});

it('bloquea la escritura con proyecto archivado, fuera de fase o con solicitud de paso pendiente', function (): void {
    $day = CarbonImmutable::parse('2026-11-05');
    $archived = controlProject($this->manager);
    $archived->update(['status' => 'archivado']);
    $execution = controlProject($this->manager, ProjectPhase::Ejecucion);

    expect(fn () => $this->service->record($this->manager, $archived, $day))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->record($this->manager, $execution, $day))->toThrow(DomainException::class, 'Seguimiento y control');

    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    expect(fn () => $this->service->record($this->manager, $this->project, $day))->toThrow(DomainException::class, 'pendiente');
});
