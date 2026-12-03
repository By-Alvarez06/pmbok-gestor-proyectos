<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Enums\TaskStatus;
use App\Models\AuditLog;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\TaskService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * Instantánea de Planificación con línea base y equipo congelados.
 *
 * @return array<string, mixed>
 */
function executionSnapshots(): array
{
    return ['planificacion' => ['artifacts' => [
        'baseline' => [
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']],
            'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []]],
            'cost' => ['items' => [], 'total' => 0.0],
        ],
        'plan' => ['team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora']]],
    ]]];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function taskData(array $overrides = []): array
{
    return [
        'name' => 'Maquetar portal',
        'source_type' => 'activity',
        'source_id' => 'ac1',
        'assignee_id' => 'tm1',
        'start_date' => '2027-03-01',
        'end_date' => '2027-03-10',
        ...$overrides,
    ];
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(TaskService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => executionSnapshots(),
    ]);
});

it('crea una tarea vinculada a la línea base con el nombre del miembro y la audita', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData(), '127.0.0.1');

    expect($task->status)->toBe(TaskStatus::PorHacer)
        ->and($task->progress)->toBe(0)
        ->and($task->assignee_name)->toBe('Ana Ruiz')
        ->and($task->source_id)->toBe('ac1')
        ->and(AuditLog::query()->where('action', 'execution_task.created')->where('entity_type', 'execution_task')->count())->toBe(1);
});

it('admite tareas sin vínculo y con responsable en texto libre', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData(['source_type' => null, 'source_id' => null, 'assignee_id' => null, 'assignee_name' => 'Luis Paz']));

    expect($task->source_id)->toBeNull()
        ->and($task->assignee_name)->toBe('Luis Paz');
});

it('rechaza vínculos, responsables y fechas inválidos', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, taskData($override)))
        ->toThrow(DomainException::class, $message);
})->with([
    'vínculo inexistente' => [['source_id' => 'nope'], 'vínculo'],
    'miembro fuera del equipo' => [['assignee_id' => 'nope'], 'equipo'],
    'sin responsable' => [['assignee_id' => null, 'assignee_name' => ''], 'responsable'],
    'fin anterior al inicio' => [['end_date' => '2027-02-01'], 'fin'],
]);

it('mover a Hecha fija el avance en 100 y salir de Hecha exige un avance menor a 100', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());

    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 40);
    expect($task->status)->toBe(TaskStatus::EnCurso)->and($task->progress)->toBe(40);

    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::Hecha);
    expect($task->progress)->toBe(100);

    expect(fn () => $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso))
        ->toThrow(DomainException::class, 'avance');
    expect(fn () => $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 100))
        ->toThrow(DomainException::class, 'avance');

    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 80);
    expect($task->progress)->toBe(80)
        ->and(AuditLog::query()->where('action', 'execution_task.moved')->count())->toBe(3);
});

it('mover a la misma columna sin cambios no audita', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());

    $this->service->move($this->manager, $this->project, $task, TaskStatus::PorHacer);

    expect(AuditLog::query()->where('action', 'execution_task.moved')->count())->toBe(0);
});

it('actualiza una tarea auditando solo los campos modificados y exige avance menor a 100 fuera de Hecha', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());

    $updated = $this->service->update($this->manager, $this->project, $task, taskData(['name' => 'Maquetar portal v2', 'progress' => 30]));

    $log = AuditLog::query()->where('action', 'execution_task.updated')->firstOrFail();
    expect($updated->name)->toBe('Maquetar portal v2')
        ->and($updated->progress)->toBe(30)
        ->and($log->old_values['name'])->toBe('Maquetar portal')
        ->and($log->new_values['name'])->toBe('Maquetar portal v2');

    expect(fn () => $this->service->update($this->manager, $this->project, $task->refresh(), taskData(['progress' => 100])))
        ->toThrow(DomainException::class, 'Hecha');
});

it('conserva el avance 100 al editar una tarea hecha', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());
    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::Hecha);

    $updated = $this->service->update($this->manager, $this->project, $task, taskData(['name' => 'Otro nombre', 'progress' => 10]));

    expect($updated->progress)->toBe(100)->and($updated->status)->toBe(TaskStatus::Hecha);
});

it('no borra tareas con horas registradas y sí las que no tienen', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());
    WorkEntry::factory()->create(['project_id' => (string) $this->project->getKey(), 'task_id' => (string) $task->getKey()]);

    expect(fn () => $this->service->delete($this->manager, $this->project, $task))
        ->toThrow(DomainException::class, 'registros de trabajo');

    $free = $this->service->create($this->manager, $this->project, taskData(['name' => 'Libre']));
    $this->service->delete($this->manager, $this->project, $free);

    expect(ProjectTask::query()->where('name', 'Libre')->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'execution_task.deleted')->count())->toBe(1);
});

it('bloquea escrituras con proyecto archivado, fuera de fase o con solicitud de paso pendiente', function (): void {
    $task = $this->service->create($this->manager, $this->project, taskData());

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->create($this->manager, $planning, taskData()))->toThrow(DomainException::class, 'Ejecución');

    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);
    expect(fn () => $this->service->create($this->manager, $archived, taskData()))->toThrow(DomainException::class, 'archivado');

    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Ejecucion->value,
        'to_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);
    expect(fn () => $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 10))->toThrow(DomainException::class, 'pendiente')
        ->and(fn () => $this->service->update($this->manager, $this->project, $task, taskData()))->toThrow(DomainException::class, 'pendiente')
        ->and(fn () => $this->service->delete($this->manager, $this->project, $task))->toThrow(DomainException::class, 'pendiente');
});

it('permite escribir durante Seguimiento y control', function (): void {
    $control = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => executionSnapshots(),
    ]);

    expect($this->service->create($this->manager, $control, taskData())->name)->toBe('Maquetar portal');
});

it('rechaza operar con una tarea de otro proyecto', function (): void {
    $other = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey(), 'closed_phase_snapshots' => executionSnapshots()]);
    $task = $this->service->create($this->manager, $other, taskData());

    expect(fn () => $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 10))
        ->toThrow(DomainException::class, 'no pertenece');
});

it('agrupa el tablero por columna en orden de creación', function (): void {
    $a = $this->service->create($this->manager, $this->project, taskData(['name' => 'A']));
    $this->service->create($this->manager, $this->project, taskData(['name' => 'B']));
    $this->service->move($this->manager, $this->project, $a, TaskStatus::EnCurso, 10);

    $board = $this->service->board($this->project);

    expect(array_keys($board))->toBe(['por_hacer', 'en_curso', 'bloqueada', 'hecha'])
        ->and($board['por_hacer'])->toHaveCount(1)
        ->and($board['en_curso'][0]->name)->toBe('A')
        ->and($board['hecha'])->toBe([]);
});

it('guarda el historial de avance con una entrada por día', function (): void {
    $today = now('UTC')->format('Y-m-d');
    $task = $this->service->create($this->manager, $this->project, taskData());
    expect($task->progress_history)->toBe([['date' => $today, 'progress' => 0]]);

    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::EnCurso, 40);
    $task = $this->service->move($this->manager, $this->project, $task, TaskStatus::Hecha);
    $task = $this->service->update($this->manager, $this->project, $task, taskData(['name' => 'Nuevo nombre']));

    expect($task->progress_history)->toBe([['date' => $today, 'progress' => 100]]);
});
