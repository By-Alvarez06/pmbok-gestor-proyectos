<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\RiskTrackingStatus;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;
use App\Services\RiskTrackingService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(RiskTrackingService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['plan' => ['risks' => [
            ['id' => 'ri1', 'description' => 'Retraso del proveedor', 'probability' => 4, 'impact' => 5, 'severity' => 20, 'response' => 'Contratar alterno', 'owner' => 'Luis Paz'],
            ['id' => 'ri2', 'description' => 'Rotación del equipo', 'probability' => 2, 'impact' => 3, 'severity' => 6, 'response' => 'Documentar', 'owner' => 'Ana Ruiz'],
        ]]]]],
    ]);
    $this->id = (string) $this->project->getKey();
    $this->data = ['description' => 'Cambio regulatorio', 'probability' => 3, 'impact' => 4, 'response' => 'Asesoría legal', 'owner' => 'Ana Ruiz', 'trigger' => 'Nueva norma publicada'];
});

it('materializa los riesgos del plan de forma idempotente', function (): void {
    $this->service->ensureForProject($this->manager, $this->project, '127.0.0.1');
    $this->service->ensureForProject($this->manager, $this->project);

    $list = $this->service->list($this->project);
    expect($list)->toHaveCount(2)
        ->and($list[0]->source)->toBe('plan')
        ->and($list[0]->risk_id)->toBe('ri1')
        ->and($list[0]->status)->toBe(RiskTrackingStatus::Identificado)
        ->and($list[0]->history[0]['status'])->toBe('identificado')
        ->and(AuditLog::query()->where('action', 'risk_tracking.created')->count())->toBe(2);
});

it('crea un riesgo nuevo y lo audita', function (): void {
    $risk = $this->service->create($this->manager, $this->project, $this->data, '127.0.0.1');

    expect($risk->source)->toBe('nuevo')
        ->and($risk->risk_id)->toBeNull()
        ->and($risk->probability)->toBe(3)
        ->and($risk->trigger)->toBe('Nueva norma publicada')
        ->and($risk->created_by)->toBe((string) $this->manager->getKey())
        ->and(AuditLog::query()->where('action', 'risk_tracking.created')->where('entity_type', 'risk_tracking')->count())->toBe(1);
});

it('rechaza un riesgo nuevo inválido', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, [...$this->data, ...$override]))->toThrow(DomainException::class, $message);
})->with([
    'sin descripción' => [['description' => ' '], 'descripción'],
    'probabilidad fuera de rango' => [['probability' => 6], 'probabilidad'],
    'impacto fuera de rango' => [['impact' => 0], 'impacto'],
]);

it('cambia el estado conservando el historial y actualizando el disparador', function (): void {
    $risk = $this->service->create($this->manager, $this->project, $this->data);

    $risk = $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'vigilado', 'note' => 'En observación.', 'trigger' => 'Otro disparador']);
    $risk = $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'mitigado']);

    expect($risk->status)->toBe(RiskTrackingStatus::Mitigado)
        ->and($risk->trigger)->toBe('Otro disparador')
        ->and($risk->history)->toHaveCount(3)
        ->and($risk->history[1])->toMatchArray(['status' => 'vigilado', 'by_name' => $this->manager->name, 'note' => 'En observación.'])
        ->and(AuditLog::query()->where('action', 'risk_tracking.status_changed')->count())->toBe(2);
});

it('rechaza un estado inválido', function (): void {
    $risk = $this->service->create($this->manager, $this->project, $this->data);

    expect(fn () => $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'raro']))->toThrow(DomainException::class, 'estado');
});

it('vincula un riesgo materializado con un incidente o una solicitud del mismo proyecto', function (): void {
    $risk = $this->service->create($this->manager, $this->project, $this->data);
    $incident = Incident::factory()->create(['project_id' => $this->id]);
    $change = ChangeRequest::factory()->create(['project_id' => $this->id]);

    $risk = $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'materializado', 'incident_id' => (string) $incident->getKey(), 'change_request_id' => (string) $change->getKey()]);

    expect($risk->incident_id)->toBe((string) $incident->getKey())
        ->and($risk->change_request_id)->toBe((string) $change->getKey());

    $foreignIncident = Incident::factory()->create();
    $foreignChange = ChangeRequest::factory()->create();
    expect(fn () => $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'materializado', 'incident_id' => (string) $foreignIncident->getKey()]))->toThrow(DomainException::class, 'incidente')
        ->and(fn () => $this->service->changeStatus($this->manager, $this->project, $risk, ['status' => 'materializado', 'change_request_id' => (string) $foreignChange->getKey()]))->toThrow(DomainException::class, 'solicitud');
});

it('borra solo riesgos nuevos', function (): void {
    $this->service->ensureForProject($this->manager, $this->project);
    $planRisk = RiskTracking::query()->where('risk_id', 'ri1')->firstOrFail();
    $new = $this->service->create($this->manager, $this->project, $this->data);

    expect(fn () => $this->service->delete($this->manager, $this->project, $planRisk))->toThrow(DomainException::class, 'plan');

    $this->service->delete($this->manager, $this->project, $new);

    expect(RiskTracking::query()->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'risk_tracking.deleted')->count())->toBe(1);
});

it('recalcula el entregable de la fase tras cada escritura', function (): void {
    LessonLearned::factory()->create(['project_id' => $this->id]);
    $done = fn (): array => collect($this->project->refresh()->deliverableStates())->pluck('completed')->filter()->all();

    expect($done())->toBe([]);
    $risk = $this->service->create($this->manager, $this->project, $this->data);
    expect($done())->toHaveCount(1);
    $this->service->delete($this->manager, $this->project, $risk);
    expect($done())->toBe([]);
});

it('rechaza riesgos de otro proyecto y bloquea la escritura fuera de las condiciones', function (): void {
    $foreign = RiskTracking::factory()->create();
    $archived = Project::factory()->archived()->create();
    $execution = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();

    expect(fn () => $this->service->changeStatus($this->manager, $this->project, $foreign, ['status' => 'vigilado']))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->delete($this->manager, $this->project, $foreign))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->create($this->manager, $archived, $this->data))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->ensureForProject($this->manager, $execution))->toThrow(DomainException::class, 'Seguimiento y control');
});

it('lista los riesgos del proyecto en orden de creación', function (): void {
    $this->service->create($this->manager, $this->project, [...$this->data, 'description' => 'Primero']);
    $this->service->create($this->manager, $this->project, [...$this->data, 'description' => 'Segundo']);
    RiskTracking::factory()->create();

    expect(array_map(static fn (RiskTracking $risk): string => $risk->description, $this->service->list($this->project)))->toBe(['Primero', 'Segundo']);
});
