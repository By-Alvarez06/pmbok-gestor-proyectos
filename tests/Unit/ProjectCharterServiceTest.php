<?php

declare(strict_types=1);

use App\Enums\CharterDecisionType;
use App\Enums\CharterStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use App\Services\ProjectCharterService;
use Carbon\CarbonImmutable;
use Database\Factories\ProjectCharterFactory;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(ProjectCharterService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->create([
        'manager_id' => (string) $this->manager->getKey(),
        'planned_budget' => 18000.0,
    ]);
});

it('crea un borrador cuando faltan campos obligatorios y lo audita', function (): void {
    $charter = $this->service->save($this->manager, $this->project, ['objective' => '  Objetivo inicial  '], null);

    expect($charter->status)->toBe(CharterStatus::Borrador)
        ->and($charter->version)->toBe(1)
        ->and($charter->objective)->toBe('Objetivo inicial')
        ->and($this->service->missingFields($charter))->toHaveCount(8)
        ->and(AuditLog::query()->where('action', 'project_charter.created')->count())->toBe(1);
});

it('pasa a lista para aprobación al completar los obligatorios e incrementa la versión', function (): void {
    $draft = $this->service->save($this->manager, $this->project, ['objective' => 'Objetivo'], null);

    $charter = $this->service->save($this->manager, $this->project, ProjectCharterFactory::completeContent(), $draft->version);

    expect($charter->status)->toBe(CharterStatus::ListaParaAprobacion)
        ->and($charter->version)->toBe(2)
        ->and($charter->preliminary_start_date->format('Y-m-d'))->toBe('2027-01-11')
        ->and(AuditLog::query()->where('action', 'project_charter.updated')->latest()->first()?->new_values['status'])
        ->toBe(CharterStatus::ListaParaAprobacion->value);
});

it('rechaza un guardado con versión desactualizada', function (): void {
    $this->service->save($this->manager, $this->project, ['objective' => 'Uno'], null);

    $this->service->save($this->manager, $this->project, ['objective' => 'Dos'], 7);
})->throws(DomainException::class, 'El acta cambió mientras la revisabas');

it('exige confirmación para editar un acta aprobada y al confirmar anula la aprobación', function (): void {
    ProjectCharter::factory()->approved()->create(['project_id' => (string) $this->project->getKey()]);
    $data = [...ProjectCharterFactory::completeContent(), 'objective' => 'Objetivo ajustado'];

    expect(fn () => $this->service->save($this->manager, $this->project, $data, 1))
        ->toThrow(DomainException::class, 'confirma que deseas anular');

    $charter = $this->service->save($this->manager, $this->project, $data, 1, confirmVoidApproval: true);

    expect($charter->status)->toBe(CharterStatus::ListaParaAprobacion)
        ->and($charter->approved_at)->toBeNull()
        ->and($charter->latestDecision()['type'] ?? null)->toBe(CharterDecisionType::Anulada->value)
        ->and(AuditLog::query()->where('action', 'project_charter.approval_voided')->count())->toBe(1);
});

it('no permite escribir el acta fuera de Inicio, archivado o con paso pendiente', function (Closure $arrange, string $message): void {
    $project = $arrange($this->project);

    expect(fn () => $this->service->save($this->manager, $project, ['objective' => 'X'], null))
        ->toThrow(DomainException::class, $message);
})->with([
    'fuera de Inicio' => [fn (Project $p) => tap($p)->update(['current_phase' => ProjectPhase::Planificacion->value]), 'fase de Inicio'],
    'archivado' => [fn (Project $p) => tap($p)->update(['status' => 'archivado']), 'archivado'],
    'paso pendiente' => [function (Project $p): Project {
        PhaseTransition::query()->create([
            'project_id' => (string) $p->getKey(),
            'transition_type' => PhaseTransitionType::Avance->value,
            'from_phase' => ProjectPhase::Inicio->value,
            'to_phase' => ProjectPhase::Planificacion->value,
            'status' => PhaseTransitionStatus::Pendiente->value,
            'requested_by' => 'x',
            'requested_by_name' => 'Gerente',
            'request_comment' => 'Solicitud de prueba',
            'requested_at' => now('UTC'),
        ]);

        return $p;
    }, 'solicitud de paso de fase pendiente'],
]);

it('propone presupuesto y fecha de inicio del proyecto para un acta nueva', function (): void {
    expect($this->service->draftDefaults($this->project))->toMatchArray(['preliminary_budget' => 18000.0])
        ->and($this->service->findFor($this->project))->toBeNull();
});

function decideCharter(Project $project, User $actor, CharterDecisionType $type, int $version = 1): ProjectCharter
{
    return app(ProjectCharterService::class)->decide(
        $actor, $project, $type, $version, 'María Torres', CarbonImmutable::parse('2026-12-01'), 'Decisión registrada en comité.',
    );
}

it('aprueba un acta lista, copia sus datos al proyecto y completa el entregable del sponsor', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    ProjectCharter::factory()->ready()->create(['project_id' => (string) $this->project->getKey()]);

    $charter = decideCharter($this->project, $superadmin, CharterDecisionType::Aprobada);
    $project = $this->project->refresh();
    $sponsorTemplate = PhaseDeliverableTemplate::query()->where('code', 'ini-aprobacion-sponsor')->firstOrFail();

    expect($charter->status)->toBe(CharterStatus::Aprobada)
        ->and($charter->approved_at)->not->toBeNull()
        ->and($charter->version)->toBe(2)
        ->and($charter->decisionList())->toHaveCount(1)
        ->and($project->planned_budget)->toBe(25000.0)
        ->and($project->planned_start_date->format('Y-m-d'))->toBe('2027-01-11')
        ->and($project->planned_end_date->format('Y-m-d'))->toBe('2027-07-30')
        ->and($project->deliverableStates()[(string) $sponsorTemplate->getKey()]['completed'])->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project.preliminary_data_synced')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'project_charter.approved')->count())->toBe(1);
});

it('devuelve un acta a borrador conservando el historial y sin tocar el proyecto', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    ProjectCharter::factory()->ready()->create(['project_id' => (string) $this->project->getKey()]);

    $charter = decideCharter($this->project, $superadmin, CharterDecisionType::Devuelta);

    expect($charter->status)->toBe(CharterStatus::Borrador)
        ->and($charter->latestDecision()['type'])->toBe(CharterDecisionType::Devuelta->value)
        ->and($this->project->refresh()->planned_end_date)->toBeNull()
        ->and(AuditLog::query()->where('action', 'project_charter.returned')->count())->toBe(1);
});

it('al anular una aprobación no revierte los datos copiados al proyecto', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    ProjectCharter::factory()->ready()->create(['project_id' => (string) $this->project->getKey()]);
    decideCharter($this->project, $superadmin, CharterDecisionType::Aprobada);

    $charter = $this->service->save($this->manager, $this->project->refresh(), [...ProjectCharterFactory::completeContent(), 'preliminary_budget' => 1], 2, confirmVoidApproval: true);

    expect($charter->decisionList())->toHaveCount(2)
        ->and($this->project->refresh()->planned_budget)->toBe(25000.0);
});

it('rechaza decidir sobre un acta que no está lista, con versión vieja, anulación directa o paso pendiente', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $charter = ProjectCharter::factory()->create(['project_id' => (string) $this->project->getKey()]);

    expect(fn () => decideCharter($this->project, $superadmin, CharterDecisionType::Aprobada))
        ->toThrow(DomainException::class, 'lista para aprobación')
        ->and(fn () => decideCharter($this->project, $superadmin, CharterDecisionType::Anulada))
        ->toThrow(DomainException::class, 'anulación');

    $charter->update(['status' => CharterStatus::ListaParaAprobacion->value]);
    expect(fn () => decideCharter($this->project, $superadmin, CharterDecisionType::Aprobada, 9))
        ->toThrow(DomainException::class, 'El acta cambió');

    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x',
        'requested_by_name' => 'Gerente',
        'request_comment' => 'Solicitud',
        'requested_at' => now('UTC'),
    ]);
    expect(fn () => decideCharter($this->project, $superadmin, CharterDecisionType::Aprobada))
        ->toThrow(DomainException::class, 'solicitud de paso de fase pendiente');
});
