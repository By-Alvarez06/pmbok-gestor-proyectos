<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\ClosureReport;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = reportProject();
    $this->project->update(['manager_id' => (string) $this->manager->getKey()]);
    $this->url = '/proyectos/'.$this->project->getKey().'/cierre/informe';
});

it('muestra el estado vacío y permite al gerente generar el informe', function (): void {
    $this->actingAs($this->manager)->get($this->url)->assertOk()->assertSee('Aún no se ha generado el informe final')->assertSee('Generar informe');

    $this->actingAs($this->manager)->post($this->url)->assertRedirect($this->url);

    $this->actingAs($this->manager)->get($this->url)->assertOk()
        ->assertSee('Generación 1')
        ->assertSee('Portal web')
        ->assertSee('Alcance')->assertSee('Cronograma')->assertSee('Costo')->assertSee('Calidad')->assertSee('Versiones de la línea base')
        ->assertSee('Regenerar informe');
});

it('al regenerar sube el número de generación', function (): void {
    $this->actingAs($this->manager)->post($this->url);
    $this->actingAs($this->manager)->post($this->url);

    expect(ClosureReport::query()->firstOrFail()->generation)->toBe(2);
});

it('deniega la generación a otro gerente y al Superadmin, que solo consulta', function (): void {
    $this->actingAs(User::factory()->administrador()->create())->post($this->url)->assertForbidden();
    $this->actingAs(User::factory()->superadmin()->create())->post($this->url)->assertForbidden();

    $this->actingAs(User::factory()->superadmin()->create())->get($this->url)->assertOk()->assertDontSee('Generar informe');
});

it('rechaza generar fuera de Cierre con un mensaje en pantalla', function (): void {
    $this->project->update(['current_phase' => ProjectPhase::SeguimientoControl->value]);

    $this->actingAs($this->manager)->post($this->url)->assertForbidden();
    expect(ClosureReport::query()->count())->toBe(0);
});

it('no muestra proyectos ajenos', function (): void {
    $other = Project::factory()->inPhase(ProjectPhase::Cierre)->create();

    $this->actingAs($this->manager)->get('/proyectos/'.$other->getKey().'/cierre/informe')->assertForbidden();
});
