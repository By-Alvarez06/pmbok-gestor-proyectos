<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => closureSnapshots([['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']]),
    ]);
    $this->url = '/proyectos/'.$this->project->getKey().'/cierre';
});

it('muestra las condiciones de cierre con su estado en texto', function (): void {
    ChangeRequest::factory()->pending()->create(['project_id' => (string) $this->project->getKey(), 'title' => 'Ampliar módulo']);

    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('Condiciones de cierre')
        ->assertSee('Portal web')
        ->assertSee('Sin entregable')
        ->assertSee('Ampliar módulo')
        ->assertSee('Pendiente')
        ->assertSee('Aún no se puede solicitar el cierre');
});

it('refleja como cumplidas las condiciones al aceptar el entregable', function (): void {
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey().'/ejecucion/entregables')->assertOk();
    $deliverable = ProjectDeliverable::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();
    $deliverable->update(['status' => DeliverableAcceptanceStatus::Presentado->value]);

    $this->actingAs($this->manager)
        ->patch('/proyectos/'.$this->project->getKey().'/ejecucion/entregables/'.$deliverable->getKey().'/decision', ['decision' => 'aceptado', 'decided_by' => 'Cliente'])
        ->assertRedirect();

    $this->actingAs($this->manager)->get($this->url)->assertOk()->assertSee('Cumplida');
});

it('deniega el cierre a otro gerente y lo deja en lectura al Superadmin', function (): void {
    $other = User::factory()->administrador()->create();
    $this->actingAs($other)->get($this->url)->assertForbidden();

    $this->actingAs(User::factory()->superadmin()->create())->get($this->url)->assertOk()->assertSee('solo lectura');
});
