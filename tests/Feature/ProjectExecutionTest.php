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
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => [
            'baseline' => [
                'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']],
                'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []]],
                'cost' => ['items' => [], 'total' => 0.0],
            ],
            'plan' => ['team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora']]],
        ]]],
    ]);
    $this->base = '/proyectos/'.$this->project->getKey().'/ejecucion';
    $this->validTask = ['name' => 'Maquetar portal', 'source' => 'activity:ac1', 'assignee_id' => 'tm1', 'start_date' => '2027-03-01', 'end_date' => '2027-03-10'];
});

it('muestra el tablero vacío con sus cuatro columnas y el formulario al gerente asignado', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Ejecución del proyecto')
        ->assertSee('Por hacer')
        ->assertSee('En curso')
        ->assertSee('Bloqueada')
        ->assertSee('Hecha')
        ->assertSee('Aún no hay tareas')
        ->assertSee('Añadir tarea')
        ->assertSee('Ana Ruiz')
        ->assertDontSee('draggable');
});

it('niega el acceso a otro gerente y lo audita', function (): void {
    $other = User::factory()->administrador()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base.'/tareas', $this->validTask)->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_execution')->count())->toBe(2);
});

it('permite al Superadmin consultar el tablero en solo lectura', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    ProjectTask::factory()->create(['project_id' => (string) $this->project->getKey(), 'name' => 'Tarea visible']);

    $this->actingAs($superadmin)->get($this->base)
        ->assertOk()
        ->assertSee('Tarea visible')
        ->assertSee('solo lectura')
        ->assertDontSee('Añadir tarea');
    $this->actingAs($superadmin)->post($this->base.'/tareas', $this->validTask)->assertForbidden();
});

it('crea una tarea validando en línea y la muestra en su columna', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/tareas', [])
        ->assertSessionHasErrors(['name', 'start_date', 'end_date']);
    $this->actingAs($this->manager)->post($this->base.'/tareas', [...$this->validTask, 'end_date' => '2027-02-01'])
        ->assertSessionHasErrors('end_date');
    $this->actingAs($this->manager)->post($this->base.'/tareas', [...$this->validTask, 'assignee_id' => null, 'assignee_name' => ''])
        ->assertSessionHasErrors('assignee_id');

    $this->actingAs($this->manager)->post($this->base.'/tareas', $this->validTask)->assertRedirect($this->base);

    $task = ProjectTask::query()->firstOrFail();
    expect($task->source_type)->toBe('activity')->and($task->source_id)->toBe('ac1');
    $this->actingAs($this->manager)->get($this->base)->assertSee('Maquetar portal')->assertSee('Mover a');
});

it('mueve una tarea entre columnas con botones y respeta la regla de Hecha', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/tareas', $this->validTask);
    $task = ProjectTask::query()->firstOrFail();
    $url = $this->base.'/tareas/'.$task->getKey().'/estado';

    $this->actingAs($this->manager)->patch($url, ['status' => 'en_curso', 'progress' => 40])->assertRedirect($this->base);
    expect($task->refresh()->status)->toBe(TaskStatus::EnCurso)->and($task->progress)->toBe(40);

    $this->actingAs($this->manager)->patch($url, ['status' => 'hecha'])->assertRedirect($this->base);
    expect($task->refresh()->progress)->toBe(100);

    $this->actingAs($this->manager)->from($this->base)->patch($url, ['status' => 'en_curso'])
        ->assertRedirect($this->base)
        ->assertSessionHasErrors('execution');
    $this->actingAs($this->manager)->patch($url, ['status' => 'inexistente'])->assertSessionHasErrors('status');
});

it('edita y elimina una tarea y bloquea el borrado si tiene horas', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/tareas', $this->validTask);
    $task = ProjectTask::query()->firstOrFail();

    $this->actingAs($this->manager)->get($this->base.'?editar='.$task->getKey())->assertSee('Editar tarea')->assertSee('Maquetar portal');
    $this->actingAs($this->manager)->put($this->base.'/tareas/'.$task->getKey(), [...$this->validTask, 'name' => 'Maquetar v2', 'progress' => 25])->assertRedirect($this->base);
    expect($task->refresh()->name)->toBe('Maquetar v2')->and($task->progress)->toBe(25);

    $this->actingAs($this->manager)->get($this->base)->assertSee('data-confirm-dialog="confirm-execution-dialog"', false);

    WorkEntry::factory()->create(['project_id' => (string) $this->project->getKey(), 'task_id' => (string) $task->getKey()]);
    $this->actingAs($this->manager)->from($this->base)->delete($this->base.'/tareas/'.$task->getKey())->assertSessionHasErrors('execution');
    expect(ProjectTask::query()->count())->toBe(1);

    WorkEntry::query()->delete();
    $this->actingAs($this->manager)->delete($this->base.'/tareas/'.$task->getKey())->assertRedirect($this->base);
    expect(ProjectTask::query()->count())->toBe(0);
});

it('no opera con tareas de otro proyecto', function (): void {
    $foreign = ProjectTask::factory()->create();

    $this->actingAs($this->manager)->patch($this->base.'/tareas/'.$foreign->getKey().'/estado', ['status' => 'en_curso'])->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/tareas/'.$foreign->getKey())->assertNotFound();
});

it('deniega escribir fuera de Ejecución y Seguimiento y control y muestra el tablero en lectura', function (): void {
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $url = '/proyectos/'.$planning->getKey().'/ejecucion';

    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('solo lectura')->assertDontSee('Añadir tarea');
    $this->actingAs($this->manager)->post($url.'/tareas', $this->validTask)->assertForbidden();
});

it('bloquea los cambios mientras haya una solicitud de paso pendiente', function (): void {
    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::Ejecucion->value,
        'to_phase' => ProjectPhase::SeguimientoControl->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('solicitud de paso')->assertDontSee('Añadir tarea');
    $this->actingAs($this->manager)->from($this->base)->post($this->base.'/tareas', $this->validTask)->assertSessionHasErrors('execution');
    expect(ProjectTask::query()->count())->toBe(0);
});

it('completa el entregable de seguimiento de tareas al crear la primera tarea', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/tareas', $this->validTask);

    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())->assertSee('Tareas registradas: 1.');
});
