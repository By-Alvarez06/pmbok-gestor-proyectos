<?php

declare(strict_types=1);

use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Database\Factories\ProjectCharterFactory;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->url = '/proyectos/'.$this->project->getKey().'/acta';
});

it('muestra el formulario del acta al gerente con el resumen de faltantes', function (): void {
    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('Acta de constitución')
        ->assertSee('Sin redactar')
        ->assertSee('faltan 9 campos obligatorios')
        ->assertSee('Guardar acta');
});

it('guarda un borrador y luego el acta completa como lista para aprobación', function (): void {
    $this->actingAs($this->manager)->put($this->url, ['objective' => 'Objetivo inicial'])
        ->assertRedirect($this->url)
        ->assertSessionHas('status');

    $charter = ProjectCharter::query()->where('project_id', (string) $this->project->getKey())->firstOrFail();
    expect($charter->status)->toBe(CharterStatus::Borrador);

    $this->actingAs($this->manager)->put($this->url, [...ProjectCharterFactory::completeContent(), 'version' => 1])
        ->assertRedirect($this->url);

    expect($charter->refresh()->status)->toBe(CharterStatus::ListaParaAprobacion);
    $this->actingAs($this->manager)->get($this->url)->assertSee('Lista para aprobación');
});

it('valida fechas y presupuesto en español', function (): void {
    $this->actingAs($this->manager)->put($this->url, [
        'preliminary_budget' => '-5',
        'preliminary_start_date' => '2027-05-01',
        'preliminary_end_date' => '2027-01-01',
    ])->assertSessionHasErrors(['preliminary_budget', 'preliminary_end_date']);
});

it('devuelve error de dominio con versión desactualizada', function (): void {
    ProjectCharter::factory()->create(['project_id' => (string) $this->project->getKey(), 'version' => 3]);

    $this->actingAs($this->manager)->from($this->url)->put($this->url, ['objective' => 'Otro', 'version' => 2])
        ->assertRedirect($this->url)
        ->assertSessionHasErrors('initiation');
});

it('impide ver o editar el acta a un gerente ajeno y tras reasignar el proyecto', function (): void {
    $other = User::factory()->administrador()->create();

    $this->actingAs($other)->get($this->url)->assertForbidden();
    $this->actingAs($other)->put($this->url, ['objective' => 'Intruso'])->assertForbidden();

    $this->project->update(['manager_id' => (string) $other->getKey()]);

    $this->actingAs($this->manager)->put($this->url, ['objective' => 'Ya no soy gerente'])->assertForbidden();
    expect(ProjectCharter::query()->count())->toBe(0);
});

it('muestra el acta en solo lectura al Superadmin y fuera de Inicio', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    ProjectCharter::factory()->ready()->create(['project_id' => (string) $this->project->getKey()]);

    $this->actingAs($superadmin)->get($this->url)->assertOk()->assertDontSee('Guardar acta');
    $this->actingAs($superadmin)->put($this->url, ['objective' => 'X'])->assertForbidden();

    $this->project->update(['current_phase' => ProjectPhase::Planificacion->value]);
    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('ya salió de la fase de Inicio')
        ->assertDontSee('Guardar acta');
});

it('pide confirmación con diálogo al editar un acta aprobada', function (): void {
    ProjectCharter::factory()->approved()->create(['project_id' => (string) $this->project->getKey()]);

    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('data-confirm-dialog="confirm-charter-dialog"', false)
        ->assertSee('Anular aprobación y guardar');
});

it('enlaza el acta desde la ficha del proyecto', function (): void {
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())
        ->assertOk()
        ->assertSee($this->url, false);
});
