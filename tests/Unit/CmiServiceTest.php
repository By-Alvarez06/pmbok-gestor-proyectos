<?php

declare(strict_types=1);

use App\Enums\HealthStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\CmiService;
use Carbon\CarbonImmutable;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function projectCreatedDaysAgo(int $days, array $attributes = []): Project
{
    $project = Project::factory()->create($attributes);
    $project->timestamps = false;
    $project->forceFill(['created_at' => CarbonImmutable::now('UTC')->subDays($days)])->save();

    return $project->refresh();
}

function completeRequired(Project $project, int $count): void
{
    $states = [];
    $templates = PhaseDeliverableTemplate::query()->where('phase', $project->current_phase->value)->where('is_required', true)->orderBy('sort_order')->get();
    foreach ($templates->take($count) as $template) {
        $states[(string) $template->getKey()] = ['completed' => true];
    }
    $project->update(['deliverable_states' => $states]);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->cmi = app(CmiService::class);
});

it('calcula los días en la fase desde la creación cuando no hay transiciones', function (): void {
    $cmi = $this->cmi->forProject(projectCreatedDaysAgo(12));

    expect($cmi->daysInPhase)->toBe(12)
        ->and($cmi->phase)->toBe(ProjectPhase::Inicio);
});

it('calcula los días en la fase desde la última aprobación que llevó a la fase actual', function (): void {
    $project = projectCreatedDaysAgo(100, ['current_phase' => ProjectPhase::Planificacion->value]);
    PhaseTransition::query()->create([
        'project_id' => (string) $project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Aprobada->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => CarbonImmutable::now('UTC')->subDays(6),
        'decided_at' => CarbonImmutable::now('UTC')->subDays(5),
    ]);

    expect($this->cmi->forProject($project)->daysInPhase)->toBe(5);
});

it('clasifica el tiempo en la fase en los bordes del umbral', function (int $days, HealthStatus $expected): void {
    $project = projectCreatedDaysAgo($days);
    completeRequired($project, 3);

    expect($this->cmi->forProject($project)->health)->toBe($expected);
})->with([
    'día 30 verde' => [30, HealthStatus::Verde],
    'día 31 ámbar' => [31, HealthStatus::Ambar],
    'día 60 ámbar' => [60, HealthStatus::Ambar],
    'día 61 rojo' => [61, HealthStatus::Rojo],
]);

it('clasifica el avance de entregables y respeta los días de gracia', function (int $completed, int $days, HealthStatus $expected): void {
    $project = projectCreatedDaysAgo($days);
    completeRequired($project, $completed);
    $indicator = $this->cmi->forProject($project)->indicators[1];

    expect($indicator->status)->toBe($expected);
})->with([
    'sin avance en gracia' => [0, 3, HealthStatus::Verde],
    'sin avance fuera de gracia' => [0, 10, HealthStatus::Rojo],
    '1 de 3 (33 %)' => [1, 10, HealthStatus::Rojo],
    '2 de 3 (67 %)' => [2, 10, HealthStatus::Ambar],
    '3 de 3' => [3, 10, HealthStatus::Verde],
]);

it('una fase sin entregables obligatorios queda en verde', function (): void {
    PhaseDeliverableTemplate::query()->where('phase', ProjectPhase::Inicio->value)->update(['is_required' => false]);
    $cmi = $this->cmi->forProject(projectCreatedDaysAgo(20));

    expect($cmi->indicators[1]->status)->toBe(HealthStatus::Verde)
        ->and($cmi->indicators[1]->value)->toBe('Sin entregables obligatorios');
});

it('evalúa la antigüedad de la solicitud pendiente y la salud general es la peor', function (): void {
    $project = projectCreatedDaysAgo(3);
    completeRequired($project, 3);
    PhaseTransition::query()->create([
        'project_id' => (string) $project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => CarbonImmutable::now('UTC')->subDays(15),
    ]);

    $cmi = $this->cmi->forProject($project);

    expect($cmi->indicators[2]->status)->toBe(HealthStatus::Rojo)
        ->and($cmi->indicators[2]->value)->toBe('15 días pendiente')
        ->and($cmi->health)->toBe(HealthStatus::Rojo)
        ->and($cmi->worstReason())->toContain('Solicitud de paso de fase');
});

it('un proyecto archivado no tiene semáforo', function (): void {
    $cmi = $this->cmi->forProject(Project::factory()->archived()->create());

    expect($cmi->health)->toBe(HealthStatus::Archivado)
        ->and($cmi->indicators)->toBe([])
        ->and($cmi->health->hasAlert())->toBeFalse()
        ->and($cmi->worstReason())->toBe('Proyecto archivado.');
});

it('resume el portafolio por fase y gerente y ordena las alertas por gravedad', function (): void {
    $ana = User::factory()->administrador()->create(['name' => 'Ana']);
    $beto = User::factory()->administrador()->create(['name' => 'Beto']);
    $late = projectCreatedDaysAgo(70, ['manager_id' => (string) $ana->getKey()]);
    $mid = projectCreatedDaysAgo(40, ['manager_id' => (string) $ana->getKey()]);
    completeRequired($late, 3);
    completeRequired($mid, 3);
    Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $beto->getKey()]);
    Project::factory()->archived()->create(['manager_id' => (string) $beto->getKey()]);

    $portfolio = $this->cmi->forPortfolio();

    expect($portfolio->total)->toBe(4)
        ->and($portfolio->byPhase['inicio'])->toBe(2)
        ->and($portfolio->byPhase['planificacion'])->toBe(1)
        ->and($portfolio->byPhase['archivado'])->toBe(1)
        ->and(array_column($portfolio->byManager, 'total', 'manager'))->toBe(['Ana' => 2, 'Beto' => 2])
        ->and(array_column($portfolio->byManager, 'alerts', 'manager'))->toBe(['Ana' => 2, 'Beto' => 0])
        ->and($portfolio->alerts)->toHaveCount(2)
        ->and($portfolio->alerts[0]->health)->toBe(HealthStatus::Rojo)
        ->and($portfolio->alerts[1]->health)->toBe(HealthStatus::Ambar)
        ->and($portfolio->pendingTransitions)->toBe(0);
});

it('agrupa los proyectos sin gerente existente', function (): void {
    Project::factory()->create(['manager_id' => '000000000000000000000000']);

    expect($this->cmi->forPortfolio()->byManager[0]['manager'])->toBe('Sin gerente asignado');
});
