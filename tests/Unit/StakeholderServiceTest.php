<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Enums\StakeholderQuadrant;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\StakeholderService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function registryDeliverableCompleted(Project $project): bool
{
    $id = (string) PhaseDeliverableTemplate::query()->where('code', 'ini-registro-interesados')->firstOrFail()->getKey();

    return (bool) ($project->refresh()->deliverableStates()[$id]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(StakeholderService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->data = ['name' => 'Ana Ruiz', 'role' => 'Usuaria clave', 'organization' => 'UTPL', 'power' => 'alto', 'interest' => 'bajo'];
});

it('deriva los cuatro cuadrantes de poder e interés', function (string $power, string $interest, StakeholderQuadrant $expected): void {
    $stakeholder = $this->service->create($this->manager, $this->project, [...$this->data, 'power' => $power, 'interest' => $interest]);

    expect($stakeholder->quadrant())->toBe($expected)
        ->and($stakeholder->engagement_strategy)->toBe($expected->suggestedStrategy());
})->with([
    ['alto', 'alto', StakeholderQuadrant::GestionarDeCerca],
    ['alto', 'bajo', StakeholderQuadrant::MantenerSatisfecho],
    ['bajo', 'alto', StakeholderQuadrant::MantenerInformado],
    ['bajo', 'bajo', StakeholderQuadrant::Monitorear],
]);

it('respeta la estrategia escrita por el gerente', function (): void {
    $stakeholder = $this->service->create($this->manager, $this->project, [...$this->data, 'engagement_strategy' => 'Reunión mensual']);

    expect($stakeholder->engagement_strategy)->toBe('Reunión mensual');
});

it('detecta duplicados sin distinguir mayúsculas ni espacios', function (): void {
    $existing = $this->service->create($this->manager, $this->project, $this->data);

    expect($this->service->findDuplicate($this->project, '  ana RUIZ ', 'utpl')?->getKey())->toBe($existing->getKey())
        ->and($this->service->findDuplicate($this->project, 'Ana Ruiz', 'Otra'))->toBeNull()
        ->and($this->service->findDuplicate($this->project, 'Ana Ruiz', 'UTPL', (string) $existing->getKey()))->toBeNull();
});

it('sincroniza el entregable al crear el primero y al borrar el último', function (): void {
    $stakeholder = $this->service->create($this->manager, $this->project, $this->data);
    expect(registryDeliverableCompleted($this->project))->toBeTrue();

    $this->service->delete($this->manager, $this->project, $stakeholder);

    expect(registryDeliverableCompleted($this->project))->toBeFalse()
        ->and(Stakeholder::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'stakeholder.deleted')->first()?->old_values)->not->toHaveKey('contact');
});

it('permite editar fuera de Inicio sin tocar los entregables', function (): void {
    $stakeholder = $this->service->create($this->manager, $this->project, $this->data);
    $this->project->update(['current_phase' => ProjectPhase::Planificacion->value]);
    $before = $this->project->refresh()->deliverableStates();

    $updated = $this->service->update($this->manager, $this->project, $stakeholder, [...$this->data, 'interest' => 'alto']);

    expect($updated->quadrant())->toBe(StakeholderQuadrant::GestionarDeCerca)
        ->and($this->project->refresh()->deliverableStates())->toBe($before);
});

it('enmascara el contacto en la bitácora', function (): void {
    $stakeholder = $this->service->create($this->manager, $this->project, [...$this->data, 'contact' => 'ana@utpl.edu.ec']);
    $this->service->update($this->manager, $this->project, $stakeholder, [...$this->data, 'contact' => 'otro@utpl.edu.ec']);

    $created = AuditLog::query()->where('action', 'stakeholder.created')->firstOrFail();
    $updated = AuditLog::query()->where('action', 'stakeholder.updated')->firstOrFail();

    expect($created->new_values['contact'])->toBe('[registrado]')
        ->and($updated->old_values['contact'])->toBe('[modificado]')
        ->and($updated->new_values['contact'])->toBe('[modificado]');
});

it('rechaza escrituras con proyecto archivado o paso pendiente', function (): void {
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

    expect(fn () => $this->service->create($this->manager, $this->project, $this->data))
        ->toThrow(DomainException::class, 'solicitud de paso de fase pendiente');

    $this->project->update(['status' => 'archivado']);
    expect(fn () => $this->service->create($this->manager, $this->project->refresh(), $this->data))
        ->toThrow(DomainException::class, 'archivado');
});
