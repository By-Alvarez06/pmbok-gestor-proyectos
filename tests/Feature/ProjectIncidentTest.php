<?php

declare(strict_types=1);

use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->task = ProjectTask::factory()->create(['project_id' => (string) $this->project->getKey(), 'name' => 'Maquetar portal']);
    $this->base = '/proyectos/'.$this->project->getKey().'/ejecucion/incidentes';
    $this->valid = ['title' => 'Servidor caído', 'description' => 'No responde.', 'priority' => 'critica', 'owner' => 'Luis Paz', 'task_id' => (string) $this->task->getKey()];
});

it('muestra el estado vacío y el formulario al gerente asignado', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Incidentes')
        ->assertSee('Aún no hay incidentes')
        ->assertSee('Registrar incidente')
        ->assertSee('Maquetar portal');
});

it('valida en línea y crea un incidente que bloquea la aceptación mientras sea crítico y esté abierto', function (): void {
    $this->actingAs($this->manager)->post($this->base, [])->assertSessionHasErrors(['title', 'description', 'priority', 'owner']);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'priority' => 'urgente'])->assertSessionHasErrors('priority');

    $this->actingAs($this->manager)->post($this->base, $this->valid)->assertRedirect($this->base);

    $this->actingAs($this->manager)->get($this->base)->assertSee('Servidor caído')->assertSee('Crítica')->assertSee('Abierto')->assertSee('Luis Paz');
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())->assertSee('Incidentes críticos abiertos: 1');
});

it('resuelve exigiendo texto y reabre conservando el historial', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $incident = Incident::query()->firstOrFail();
    $url = $this->base.'/'.$incident->getKey();

    $this->actingAs($this->manager)->patch($url.'/resolver', [])->assertSessionHasErrors('resolution');
    $this->actingAs($this->manager)->patch($url.'/resolver', ['resolution' => 'Se reinició el servidor'])->assertRedirect($this->base);
    expect($incident->refresh()->status)->toBe(IncidentStatus::Resuelto);
    $this->actingAs($this->manager)->get($this->base)->assertSee('Se reinició el servidor')->assertSee('Resuelto');

    $this->actingAs($this->manager)->patch($url.'/reabrir', ['note' => 'Volvió a caer'])->assertRedirect($this->base);
    expect($incident->refresh()->status)->toBe(IncidentStatus::Abierto);
    $this->actingAs($this->manager)->get($this->base)->assertSee('Volvió a caer')->assertSee('Se reinició el servidor');
});

it('edita y elimina un incidente con confirmación', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $incident = Incident::query()->firstOrFail();

    $this->actingAs($this->manager)->get($this->base.'?editar='.$incident->getKey())->assertSee('Editar incidente')->assertSee('Servidor caído');
    $this->actingAs($this->manager)->put($this->base.'/'.$incident->getKey(), [...$this->valid, 'priority' => 'media'])->assertRedirect($this->base);
    expect($incident->refresh()->priority->value)->toBe('media');

    $this->actingAs($this->manager)->get($this->base)->assertSee('data-confirm-dialog="confirm-incident-dialog"', false);
    $this->actingAs($this->manager)->delete($this->base.'/'.$incident->getKey())->assertRedirect($this->base);
    expect(Incident::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'like', 'incident.%')->count())->toBe(3);
});

it('niega el acceso a otro gerente y deja al Superadmin en solo lectura', function (): void {
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base, $this->valid)->assertForbidden();
    $this->actingAs($superadmin)->get($this->base)->assertOk()->assertSee('solo lectura')->assertDontSee('Registrar incidente');
    $this->actingAs($superadmin)->post($this->base, $this->valid)->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_execution')->count())->toBe(3);
});

it('no opera con incidentes de otro proyecto y deniega escribir fuera de fase', function (): void {
    $foreign = Incident::factory()->create();
    $this->actingAs($this->manager)->put($this->base.'/'.$foreign->getKey(), $this->valid)->assertNotFound();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/resolver', ['resolution' => 'x'])->assertNotFound();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/reabrir')->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->actingAs($this->manager)->post('/proyectos/'.$planning->getKey().'/ejecucion/incidentes', $this->valid)->assertForbidden();
});

it('muestra el error del servicio al reabrir un incidente que ya está abierto', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $incident = Incident::query()->firstOrFail();

    $this->actingAs($this->manager)->from($this->base)->patch($this->base.'/'.$incident->getKey().'/reabrir')
        ->assertRedirect($this->base)
        ->assertSessionHasErrors('execution');
});
