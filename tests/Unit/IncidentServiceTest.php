<?php

declare(strict_types=1);

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\IncidentService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function incidentData(array $overrides = []): array
{
    return [
        'title' => 'Servidor de pruebas caído',
        'description' => 'No responde desde la madrugada.',
        'priority' => 'critica',
        'owner' => 'Luis Paz',
        ...$overrides,
    ];
}

function incidentAcceptanceState(Project $project): bool
{
    $template = PhaseDeliverableTemplate::query()->where('code', 'eje-incidentes-aceptacion')->firstOrFail();

    return (bool) ($project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(IncidentService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
});

it('crea un incidente abierto con su historial y lo audita', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData(), '127.0.0.1');

    expect($incident->status)->toBe(IncidentStatus::Abierto)
        ->and($incident->priority)->toBe(IncidentPriority::Critica)
        ->and($incident->history)->toHaveCount(1)
        ->and($incident->history[0])->toMatchArray(['action' => 'creado', 'by_name' => $this->manager->name])
        ->and(AuditLog::query()->where('action', 'incident.created')->where('entity_type', 'incident')->count())->toBe(1);
});

it('vincula el incidente a una tarea del mismo proyecto', function (): void {
    $task = ProjectTask::factory()->create(['project_id' => $this->id]);

    $incident = $this->service->create($this->manager, $this->project, incidentData(['task_id' => (string) $task->getKey()]));
    expect($incident->task_id)->toBe((string) $task->getKey());

    $foreign = ProjectTask::factory()->create();
    expect(fn () => $this->service->create($this->manager, $this->project, incidentData(['task_id' => (string) $foreign->getKey()])))
        ->toThrow(DomainException::class, 'tarea');
});

it('rechaza datos inválidos', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, incidentData($override)))
        ->toThrow(DomainException::class, $message);
})->with([
    'sin título' => [['title' => ' '], 'título'],
    'sin descripción' => [['description' => ''], 'descripción'],
    'prioridad inválida' => [['priority' => 'urgentísima'], 'prioridad'],
    'sin responsable' => [['owner' => ''], 'responsable'],
]);

it('un incidente crítico abierto impide la aceptación y resolverlo, borrarlo o rebajarlo la libera', function (): void {
    ProjectDeliverable::factory()->accepted()->create(['project_id' => $this->id]);
    $incident = $this->service->create($this->manager, $this->project, incidentData());
    expect(incidentAcceptanceState($this->project))->toBeFalse();

    $this->service->resolve($this->manager, $this->project, $incident, 'Se reinició el servidor');
    expect(incidentAcceptanceState($this->project))->toBeTrue();

    $incident = $this->service->reopen($this->manager, $this->project, $incident);
    expect(incidentAcceptanceState($this->project))->toBeFalse();

    $this->service->update($this->manager, $this->project, $incident, incidentData(['priority' => 'alta']));
    expect(incidentAcceptanceState($this->project))->toBeTrue();

    $critical = $this->service->create($this->manager, $this->project, incidentData(['title' => 'Otro']));
    expect(incidentAcceptanceState($this->project))->toBeFalse();
    $this->service->delete($this->manager, $this->project, $critical);
    expect(incidentAcceptanceState($this->project))->toBeTrue();
});

it('resuelve con un texto de resolución y registra fecha y autor', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData());

    expect(fn () => $this->service->resolve($this->manager, $this->project, $incident, '  '))->toThrow(DomainException::class, 'resolución');

    $incident = $this->service->resolve($this->manager, $this->project, $incident, 'Se reinició el servidor');

    expect($incident->status)->toBe(IncidentStatus::Resuelto)
        ->and($incident->resolution)->toBe('Se reinició el servidor')
        ->and($incident->resolved_by_name)->toBe($this->manager->name)
        ->and($incident->resolved_at)->not->toBeNull()
        ->and(fn () => $this->service->resolve($this->manager, $this->project, $incident, 'otra vez'))->toThrow(DomainException::class, 'abierto')
        ->and(AuditLog::query()->where('action', 'incident.resolved')->count())->toBe(1);
});

it('reabre un incidente resuelto conservando todo el historial', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData());
    expect(fn () => $this->service->reopen($this->manager, $this->project, $incident))->toThrow(DomainException::class, 'resuelto');

    $incident = $this->service->resolve($this->manager, $this->project, $incident, 'Reiniciado');
    $incident = $this->service->reopen($this->manager, $this->project, $incident, 'Volvió a caer');

    expect($incident->status)->toBe(IncidentStatus::Abierto)
        ->and($incident->resolution)->toBeNull()
        ->and($incident->resolved_at)->toBeNull()
        ->and(array_column($incident->history, 'action'))->toBe(['creado', 'resuelto', 'reabierto'])
        ->and($incident->history[1]['note'])->toBe('Reiniciado')
        ->and($incident->history[2]['note'])->toBe('Volvió a caer')
        ->and(AuditLog::query()->where('action', 'incident.reopened')->count())->toBe(1);
});

it('actualiza un incidente auditando solo los campos modificados', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData());

    $updated = $this->service->update($this->manager, $this->project, $incident, incidentData(['title' => 'Servidor caído', 'priority' => 'media']));

    $log = AuditLog::query()->where('action', 'incident.updated')->firstOrFail();
    expect($updated->title)->toBe('Servidor caído')
        ->and($updated->priority)->toBe(IncidentPriority::Media)
        ->and($log->old_values)->toMatchArray(['title' => 'Servidor de pruebas caído', 'priority' => 'critica'])
        ->and($log->new_values)->toMatchArray(['title' => 'Servidor caído', 'priority' => 'media']);

    $this->service->update($this->manager, $this->project, $updated, incidentData(['title' => 'Servidor caído', 'priority' => 'media']));
    expect(AuditLog::query()->where('action', 'incident.updated')->count())->toBe(1);
});

it('borra un incidente y lo audita', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData());

    $this->service->delete($this->manager, $this->project, $incident);

    expect(Incident::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'incident.deleted')->count())->toBe(1);
});

it('ordena la lista con los abiertos primero y por prioridad', function (): void {
    $low = $this->service->create($this->manager, $this->project, incidentData(['title' => 'Baja', 'priority' => 'baja']));
    $this->service->create($this->manager, $this->project, incidentData(['title' => 'Crítica', 'priority' => 'critica']));
    $resolved = $this->service->create($this->manager, $this->project, incidentData(['title' => 'Resuelta', 'priority' => 'critica']));
    $this->service->resolve($this->manager, $this->project, $resolved, 'Hecho');
    $this->service->create($this->manager, $this->project, incidentData(['title' => 'Alta', 'priority' => 'alta']));

    expect(array_map(static fn (Incident $incident): string => $incident->title, $this->service->list($this->project)))
        ->toBe(['Crítica', 'Alta', 'Baja', 'Resuelta'])
        ->and($low->title)->toBe('Baja');
});

it('bloquea escrituras con proyecto archivado, fuera de fase o con solicitud pendiente e incidentes ajenos', function (): void {
    $incident = $this->service->create($this->manager, $this->project, incidentData());

    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->create($this->manager, $archived, incidentData()))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->create($this->manager, $planning, incidentData()))->toThrow(DomainException::class, 'Ejecución');

    $foreign = Incident::factory()->create();
    expect(fn () => $this->service->resolve($this->manager, $this->project, $foreign, 'x'))->toThrow(DomainException::class, 'no pertenece');

    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Ejecucion->value,
        'to_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);
    expect(fn () => $this->service->update($this->manager, $this->project, $incident, incidentData()))->toThrow(DomainException::class, 'pendiente')
        ->and(fn () => $this->service->delete($this->manager, $this->project, $incident))->toThrow(DomainException::class, 'pendiente');
});
