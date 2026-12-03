<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\AuditLog;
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
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['plan' => ['team' => [['id' => 'tm1', 'name' => 'Ana Ruiz', 'role' => 'Desarrolladora']]]]]],
    ]);
    $this->task = ProjectTask::factory()->create(['project_id' => (string) $this->project->getKey(), 'name' => 'Maquetar portal']);
    $this->base = '/proyectos/'.$this->project->getKey().'/ejecucion/horas';
    $this->valid = ['task_id' => (string) $this->task->getKey(), 'date' => '2026-11-02', 'hours' => '4', 'cost' => '100.50', 'member_id' => 'tm1', 'note' => 'Maquetación'];
});

it('muestra la pantalla vacía con el formulario y los totales en cero', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Horas y costos reales')
        ->assertSee('Aún no hay registros de trabajo')
        ->assertSee('Registrar trabajo')
        ->assertSee('Maquetar portal');
});

it('valida en línea y registra una entrada que se refleja en los totales', function (): void {
    $this->actingAs($this->manager)->post($this->base, [])
        ->assertSessionHasErrors(['task_id', 'date', 'hours', 'cost', 'member_id']);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'date' => '2999-01-01'])->assertSessionHasErrors('date');
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'hours' => '0'])->assertSessionHasErrors('hours');
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'cost' => '-5'])->assertSessionHasErrors('cost');

    $this->actingAs($this->manager)->post($this->base, $this->valid)->assertRedirect($this->base);

    $this->actingAs($this->manager)->get($this->base)
        ->assertSee('Ana Ruiz')
        ->assertSee('100.50')
        ->assertSee('Total del proyecto');
    expect(WorkEntry::query()->count())->toBe(1);
});

it('edita y elimina una entrada con confirmación', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $entry = WorkEntry::query()->firstOrFail();

    $this->actingAs($this->manager)->get($this->base.'?editar='.$entry->getKey())->assertSee('Editar registro')->assertSee('Maquetación');
    $this->actingAs($this->manager)->put($this->base.'/'.$entry->getKey(), [...$this->valid, 'hours' => '6'])->assertRedirect($this->base);
    expect($entry->refresh()->hours)->toBe(6.0);

    $this->actingAs($this->manager)->get($this->base)->assertSee('data-confirm-dialog="confirm-entry-dialog"', false);
    $this->actingAs($this->manager)->delete($this->base.'/'.$entry->getKey())->assertRedirect($this->base);
    expect(WorkEntry::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'like', 'work_entry.%')->count())->toBe(3);
});

it('niega el acceso a otro gerente y deja al Superadmin en solo lectura', function (): void {
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base, $this->valid)->assertForbidden();
    $this->actingAs($superadmin)->get($this->base)->assertOk()->assertSee('solo lectura')->assertDontSee('Registrar trabajo');
    $this->actingAs($superadmin)->post($this->base, $this->valid)->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_execution')->count())->toBe(3);
});

it('no opera con entradas de otro proyecto y deniega escribir fuera de fase', function (): void {
    $foreign = WorkEntry::factory()->create();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();
    $this->actingAs($this->manager)->put($this->base.'/'.$foreign->getKey(), $this->valid)->assertNotFound();

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->actingAs($this->manager)->post('/proyectos/'.$planning->getKey().'/ejecucion/horas', $this->valid)->assertForbidden();
});

it('muestra el resumen de horas, costo y avance ponderado en el tablero', function (): void {
    $this->task->update(['start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'progress' => 50]);
    WorkEntry::factory()->create(['project_id' => (string) $this->project->getKey(), 'task_id' => (string) $this->task->getKey(), 'hours' => 8.0, 'cost' => 250.0]);

    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey().'/ejecucion')
        ->assertOk()
        ->assertSee('Avance ponderado')
        ->assertSee('50')
        ->assertSee('Horas registradas')
        ->assertSee('250.00');
});
