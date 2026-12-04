<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use App\Services\DeliverableAcceptanceService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @return array<string, mixed>
 */
function acceptanceSnapshots(): array
{
    return ['planificacion' => ['artifacts' => [
        'baseline' => [
            'scope' => [
                ['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web'],
                ['id' => 'sc2', 'code' => '1.2', 'name' => 'App móvil'],
            ],
            'schedule' => [],
            'cost' => ['items' => [], 'total' => 0.0],
        ],
        'plan' => ['quality' => [
            ['id' => 'qu1', 'deliverable' => 'portal WEB', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Aceptación del cliente'],
            ['id' => 'qu2', 'deliverable' => 'Documentación', 'criterion' => 'Revisada', 'acceptance_criteria' => 'Firmada'],
        ]],
    ]]];
}

function acceptanceState(Project $project): bool
{
    $template = PhaseDeliverableTemplate::query()->where('code', 'eje-incidentes-aceptacion')->firstOrFail();

    return (bool) ($project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(DeliverableAcceptanceService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => acceptanceSnapshots(),
    ]);
    $this->id = (string) $this->project->getKey();
});

it('materializa un entregable por elemento de alcance con sus criterios y es idempotente', function (): void {
    $this->service->ensureForProject($this->project);
    $this->service->ensureForProject($this->project);

    $deliverables = ProjectDeliverable::query()->where('project_id', $this->id)->orderBy('scope_item_id')->get();
    expect($deliverables)->toHaveCount(2)
        ->and($deliverables[0]->name)->toBe('Portal web')
        ->and($deliverables[0]->status)->toBe(DeliverableAcceptanceStatus::EnTrabajo)
        ->and($deliverables[0]->acceptance_criteria)->toHaveCount(1)
        ->and($deliverables[0]->acceptance_criteria[0]['criterion'])->toBe('Sin defectos críticos')
        ->and($deliverables[1]->acceptance_criteria)->toBe([]);
});

it('no materializa nada sin línea base', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();

    $this->service->ensureForProject($project);

    expect(ProjectDeliverable::query()->where('project_id', (string) $project->getKey())->count())->toBe(0);
});

it('lista los entregables y materializa solo en fases habilitadas', function (): void {
    expect($this->service->list($this->project))->toHaveCount(2);

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['closed_phase_snapshots' => acceptanceSnapshots()]);
    expect($this->service->list($planning))->toBe([]);
});

it('devuelve los criterios de calidad que no corresponden a ningún entregable', function (): void {
    expect($this->service->unmatchedCriteria($this->project))->toHaveCount(1)
        ->and($this->service->unmatchedCriteria($this->project)[0]['deliverable'])->toBe('Documentación');
});

it('presenta un entregable al cliente y lo audita', function (): void {
    $deliverable = $this->service->list($this->project)[0];

    $deliverable = $this->service->present($this->manager, $this->project, $deliverable, '127.0.0.1');

    expect($deliverable->status)->toBe(DeliverableAcceptanceStatus::Presentado)
        ->and($deliverable->decisions[0]['type'])->toBe('presentado')
        ->and(AuditLog::query()->where('action', 'project_deliverable.presented')->where('entity_type', 'project_deliverable')->count())->toBe(1)
        ->and(fn () => $this->service->present($this->manager, $this->project, $deliverable))->toThrow(DomainException::class, 'en trabajo');
});

it('acepta un entregable presentado guardando quién decidió y completa el entregable de aceptación', function (): void {
    $deliverable = $this->service->present($this->manager, $this->project, $this->service->list($this->project)[0]);
    expect(acceptanceState($this->project))->toBeFalse();

    $deliverable = $this->service->decide($this->manager, $this->project, $deliverable, 'aceptado', 'Marta Gil (cliente)', 'Conforme');

    $last = $deliverable->decisions[array_key_last($deliverable->decisions)];
    expect($deliverable->status)->toBe(DeliverableAcceptanceStatus::Aceptado)
        ->and($last)->toMatchArray(['type' => 'aceptado', 'decided_by_client' => 'Marta Gil (cliente)', 'note' => 'Conforme'])
        ->and(acceptanceState($this->project))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project_deliverable.accepted')->count())->toBe(1);
});

it('un incidente crítico abierto impide completar la aceptación aunque haya entregables aceptados', function (): void {
    Incident::factory()->critical()->create(['project_id' => $this->id]);
    $deliverable = $this->service->present($this->manager, $this->project, $this->service->list($this->project)[0]);

    $this->service->decide($this->manager, $this->project, $deliverable, 'aceptado', 'Marta Gil');

    expect(acceptanceState($this->project))->toBeFalse();
});

it('rechaza con motivo, devuelve el entregable a trabajo y permite presentarlo de nuevo', function (): void {
    $deliverable = $this->service->present($this->manager, $this->project, $this->service->list($this->project)[0]);

    expect(fn () => $this->service->decide($this->manager, $this->project, $deliverable, 'rechazado', 'Marta Gil', ' '))
        ->toThrow(DomainException::class, 'motivo');

    $deliverable = $this->service->decide($this->manager, $this->project, $deliverable, 'rechazado', 'Marta Gil', 'Faltan pruebas');
    expect($deliverable->status)->toBe(DeliverableAcceptanceStatus::EnTrabajo)
        ->and($deliverable->lastDecision()['type'])->toBe('rechazado')
        ->and($deliverable->lastDecision()['note'])->toBe('Faltan pruebas')
        ->and(AuditLog::query()->where('action', 'project_deliverable.rejected')->count())->toBe(1);

    $deliverable = $this->service->present($this->manager, $this->project, $deliverable);
    expect($deliverable->status)->toBe(DeliverableAcceptanceStatus::Presentado);
});

it('valida la decisión: solo sobre presentados, con quien decidió y con una decisión válida', function (): void {
    $deliverable = $this->service->list($this->project)[0];

    expect(fn () => $this->service->decide($this->manager, $this->project, $deliverable, 'aceptado', 'Marta'))->toThrow(DomainException::class, 'presentado');

    $deliverable = $this->service->present($this->manager, $this->project, $deliverable);
    expect(fn () => $this->service->decide($this->manager, $this->project, $deliverable, 'aceptado', ' '))->toThrow(DomainException::class, 'quién')
        ->and(fn () => $this->service->decide($this->manager, $this->project, $deliverable, 'quizás', 'Marta'))->toThrow(DomainException::class, 'decisión');
});

it('reabre un entregable aceptado con motivo y devuelve la aceptación a pendiente', function (): void {
    $deliverable = $this->service->present($this->manager, $this->project, $this->service->list($this->project)[0]);
    $deliverable = $this->service->decide($this->manager, $this->project, $deliverable, 'aceptado', 'Marta Gil');
    expect(acceptanceState($this->project))->toBeTrue()
        ->and(fn () => $this->service->reopen($this->manager, $this->project, $deliverable, ' '))->toThrow(DomainException::class, 'motivo');

    $deliverable = $this->service->reopen($this->manager, $this->project, $deliverable, 'Cambio de alcance acordado');

    expect($deliverable->status)->toBe(DeliverableAcceptanceStatus::EnTrabajo)
        ->and($deliverable->lastDecision()['type'])->toBe('reabierto')
        ->and(acceptanceState($this->project))->toBeFalse()
        ->and(fn () => $this->service->reopen($this->manager, $this->project, $deliverable, 'otra vez'))->toThrow(DomainException::class, 'aceptado')
        ->and(AuditLog::query()->where('action', 'project_deliverable.reopened')->count())->toBe(1);
});

it('bloquea escrituras con proyecto archivado, fuera de fase o con solicitud pendiente y entregables ajenos', function (): void {
    $deliverable = $this->service->list($this->project)[0];

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->present($this->manager, $planning, $deliverable))->toThrow(DomainException::class, 'Ejecución')
        ->and(fn () => $this->service->present($this->manager, $archived, $deliverable))->toThrow(DomainException::class, 'archivado');

    $foreign = ProjectDeliverable::factory()->create();
    expect(fn () => $this->service->present($this->manager, $this->project, $foreign))->toThrow(DomainException::class, 'no pertenece');

    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Ejecucion->value,
        'to_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);
    expect(fn () => $this->service->present($this->manager, $this->project, $deliverable))->toThrow(DomainException::class, 'pendiente');
});
