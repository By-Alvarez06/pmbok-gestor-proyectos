<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => [
            'baseline' => ['scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0]],
            'plan' => ['quality' => [
                ['id' => 'qu1', 'deliverable' => 'Portal web', 'criterion' => 'Sin defectos críticos', 'acceptance_criteria' => 'Aceptación del cliente'],
                ['id' => 'qu2', 'deliverable' => 'Manual', 'criterion' => 'Revisado', 'acceptance_criteria' => 'Firmado'],
            ]],
        ]]],
    ]);
    $this->base = '/proyectos/'.$this->project->getKey().'/ejecucion/entregables';
});

function firstDeliverable(): ProjectDeliverable
{
    return ProjectDeliverable::query()->firstOrFail();
}

it('lista los entregables de la línea base con sus criterios de aceptación', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Entregables y aceptación del cliente')
        ->assertSee('Portal web')
        ->assertSee('Sin defectos críticos')
        ->assertSee('Aceptación del cliente')
        ->assertSee('Criterios sin entregable asociado')
        ->assertSee('Manual')
        ->assertSee('Presentar al cliente');
});

it('muestra un estado vacío cuando no hay elementos de alcance en la línea base', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->manager)->get('/proyectos/'.$project->getKey().'/ejecucion/entregables')
        ->assertOk()
        ->assertSee('No hay entregables');
});

it('presenta, rechaza con motivo, vuelve a presentar, acepta y reabre un entregable', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $url = $this->base.'/'.firstDeliverable()->getKey();

    $this->actingAs($this->manager)->patch($url.'/presentar')->assertRedirect($this->base);
    expect(firstDeliverable()->status)->toBe(DeliverableAcceptanceStatus::Presentado);

    $this->actingAs($this->manager)->patch($url.'/decision', [])->assertSessionHasErrors(['decision', 'decided_by']);
    $this->actingAs($this->manager)->patch($url.'/decision', ['decision' => 'rechazado', 'decided_by' => 'Marta Gil'])->assertSessionHasErrors('note');
    $this->actingAs($this->manager)->patch($url.'/decision', ['decision' => 'rechazado', 'decided_by' => 'Marta Gil', 'note' => 'Faltan pruebas'])->assertRedirect($this->base);
    expect(firstDeliverable()->status)->toBe(DeliverableAcceptanceStatus::EnTrabajo);
    $this->actingAs($this->manager)->get($this->base)->assertSee('Rechazado')->assertSee('Faltan pruebas');

    $this->actingAs($this->manager)->patch($url.'/presentar');
    $this->actingAs($this->manager)->patch($url.'/decision', ['decision' => 'aceptado', 'decided_by' => 'Marta Gil', 'note' => 'Conforme'])->assertRedirect($this->base);
    expect(firstDeliverable()->status)->toBe(DeliverableAcceptanceStatus::Aceptado);
    $this->actingAs($this->manager)->get($this->base)->assertSee('Aceptado')->assertSee('Marta Gil');
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())->assertSee('Entregables aceptados: 1');

    $this->actingAs($this->manager)->patch($url.'/reabrir', [])->assertSessionHasErrors('note');
    $this->actingAs($this->manager)->patch($url.'/reabrir', ['note' => 'Cambio de alcance'])->assertRedirect($this->base);
    expect(firstDeliverable()->status)->toBe(DeliverableAcceptanceStatus::EnTrabajo)
        ->and(AuditLog::query()->where('action', 'like', 'project_deliverable.%')->count())->toBe(5);
});

it('muestra los errores del servicio cuando la acción no corresponde al estado', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $url = $this->base.'/'.firstDeliverable()->getKey();

    $this->actingAs($this->manager)->from($this->base)->patch($url.'/decision', ['decision' => 'aceptado', 'decided_by' => 'Marta Gil'])
        ->assertRedirect($this->base)
        ->assertSessionHasErrors('execution');
});

it('niega el acceso a otro gerente y deja al Superadmin en solo lectura', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $url = $this->base.'/'.firstDeliverable()->getKey();
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->patch($url.'/presentar')->assertForbidden();
    $this->actingAs($superadmin)->get($this->base)->assertOk()->assertSee('solo lectura')->assertDontSee('Presentar al cliente');
    $this->actingAs($superadmin)->patch($url.'/presentar')->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_execution')->count())->toBe(3);
});

it('no opera con entregables de otro proyecto y deniega escribir fuera de fase', function (): void {
    $foreign = ProjectDeliverable::factory()->create();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/presentar')->assertNotFound();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/decision', ['decision' => 'aceptado', 'decided_by' => 'X'])->assertNotFound();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/reabrir', ['note' => 'X'])->assertNotFound();

    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $own = ProjectDeliverable::factory()->create(['project_id' => (string) $planning->getKey()]);
    $this->actingAs($this->manager)->patch('/proyectos/'.$planning->getKey().'/ejecucion/entregables/'.$own->getKey().'/presentar')->assertForbidden();
});

it('muestra los entregables aunque un criterio de calidad llegue incompleto', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create([
        'manager_id' => (string) $manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => [
            'baseline' => ['scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0]],
            'plan' => ['quality' => [['deliverable' => 'Portal web', 'criterion' => 'Carga rápida'], ['criterion' => 'Sin entregable']]],
        ]]],
    ]);

    $this->actingAs($manager)->get('/proyectos/'.$project->getKey().'/ejecucion/entregables')
        ->assertOk()->assertSee('Carga rápida')->assertSee('Sin entregable');
});
