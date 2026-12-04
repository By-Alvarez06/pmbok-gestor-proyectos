<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\ExecutionMetricsService;
use App\Services\WorkEntryService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function entryData(string $taskId, array $overrides = []): array
{
    return [
        'task_id' => $taskId,
        'date' => '2026-11-02',
        'hours' => 4,
        'cost' => 100,
        'member_id' => 'tm1',
        'note' => 'Maquetación',
        ...$overrides,
    ];
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(WorkEntryService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['plan' => ['team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora']]]]]],
    ]);
    $this->task = ProjectTask::factory()->create(['project_id' => (string) $this->project->getKey()]);
    $this->taskId = (string) $this->task->getKey();
});

it('registra una entrada con el nombre del miembro, la audita y completa el entregable de horas y costos', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId), '127.0.0.1');

    $template = PhaseDeliverableTemplate::query()->where('code', 'eje-horas-costos-reales')->firstOrFail();
    expect($entry->member_name)->toBe('Ana Ruiz')
        ->and($entry->hours)->toBe(4.0)
        ->and($entry->cost)->toBe(100.0)
        ->and(AuditLog::query()->where('action', 'work_entry.created')->where('entity_type', 'work_entry')->count())->toBe(1)
        ->and($this->project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'])->toBeTrue();
});

it('admite una persona escrita a mano cuando no hay miembro del equipo y redondea el costo a dos decimales', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId, ['member_id' => null, 'member_name' => 'Luis Paz', 'cost' => '10.456', 'hours' => '1.5']));

    expect($entry->member_name)->toBe('Luis Paz')
        ->and($entry->cost)->toBe(10.46)
        ->and($entry->hours)->toBe(1.5);
});

it('rechaza datos inválidos', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, entryData($this->taskId, $override)))
        ->toThrow(DomainException::class, $message);
})->with([
    'fecha futura' => [['date' => '2999-01-01'], 'futura'],
    'sin fecha' => [['date' => ''], 'fecha'],
    'horas cero' => [['hours' => 0], 'horas'],
    'horas negativas' => [['hours' => -2], 'horas'],
    'costo negativo' => [['cost' => -1], 'costo'],
    'miembro fuera del equipo' => [['member_id' => 'nope'], 'equipo'],
    'sin persona' => [['member_id' => null, 'member_name' => ' '], 'persona'],
    'nota demasiado larga' => [['note' => str_repeat('a', 301)], 'nota'],
]);

it('rechaza tareas inexistentes o de otro proyecto', function (): void {
    $foreign = ProjectTask::factory()->create();

    expect(fn () => $this->service->create($this->manager, $this->project, entryData('inexistente')))->toThrow(DomainException::class, 'tarea')
        ->and(fn () => $this->service->create($this->manager, $this->project, entryData((string) $foreign->getKey())))->toThrow(DomainException::class, 'tarea');
});

it('actualiza una entrada, recalcula los totales y audita solo los campos modificados', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId));

    $updated = $this->service->update($this->manager, $this->project, $entry, entryData($this->taskId, ['hours' => 6, 'cost' => 150.5]));

    $log = AuditLog::query()->where('action', 'work_entry.updated')->firstOrFail();
    expect($updated->hours)->toBe(6.0)
        ->and($log->old_values)->toMatchArray(['hours' => 4.0, 'cost' => 100.0])
        ->and($log->new_values)->toMatchArray(['hours' => 6.0, 'cost' => 150.5])
        ->and(app(ExecutionMetricsService::class)->totals($this->project))->toBe(['hours' => 6.0, 'cost' => 150.5]);
});

it('no audita una actualización sin cambios y no permite cambiar la tarea', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId));
    $other = ProjectTask::factory()->create(['project_id' => (string) $this->project->getKey()]);

    $updated = $this->service->update($this->manager, $this->project, $entry, entryData((string) $other->getKey()));

    expect($updated->task_id)->toBe($this->taskId)
        ->and(AuditLog::query()->where('action', 'work_entry.updated')->count())->toBe(0);
});

it('borra una entrada, la audita y devuelve el entregable a pendiente si era la última', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId));

    $this->service->delete($this->manager, $this->project, $entry);

    $template = PhaseDeliverableTemplate::query()->where('code', 'eje-horas-costos-reales')->firstOrFail();
    expect(WorkEntry::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'work_entry.deleted')->count())->toBe(1)
        ->and($this->project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'])->toBeFalse();
});

it('bloquea escrituras con proyecto archivado, fuera de fase o con solicitud de paso pendiente', function (): void {
    $entry = $this->service->create($this->manager, $this->project, entryData($this->taskId));

    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->create($this->manager, $archived, entryData($this->taskId)))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->create($this->manager, $planning, entryData($this->taskId)))->toThrow(DomainException::class, 'Ejecución');

    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Ejecucion->value,
        'to_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);
    expect(fn () => $this->service->update($this->manager, $this->project, $entry, entryData($this->taskId)))->toThrow(DomainException::class, 'pendiente')
        ->and(fn () => $this->service->delete($this->manager, $this->project, $entry))->toThrow(DomainException::class, 'pendiente');
});

it('rechaza operar con una entrada de otro proyecto', function (): void {
    $foreign = WorkEntry::factory()->create();

    expect(fn () => $this->service->delete($this->manager, $this->project, $foreign))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->update($this->manager, $this->project, $foreign, entryData($this->taskId)))->toThrow(DomainException::class, 'no pertenece');
});
