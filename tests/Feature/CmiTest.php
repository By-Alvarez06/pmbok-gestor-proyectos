<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create(['name' => 'Gerente Uno']);
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->create(['manager_id' => (string) $this->manager->getKey(), 'name' => 'Proyecto Uno']);
});

it('muestra al gerente el CMI de su proyecto con fase, días, entregables y semáforo', function (): void {
    $this->project->timestamps = false;
    $this->project->forceFill(['created_at' => CarbonImmutable::now('UTC')->subDays(45)])->save();

    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey().'/cmi')
        ->assertOk()
        ->assertSee('Cuadro de mando del proyecto')
        ->assertSee('Inicio')
        ->assertSee('45 días')
        ->assertSee('0 de 3 completos')
        ->assertSee('Tiempo en la fase')
        ->assertSee('Rojo')
        ->assertSee('<caption', false);
});

it('muestra al Superadmin el CMI de cualquier proyecto y bloquea a otro gerente con auditoría', function (): void {
    $url = '/proyectos/'.$this->project->getKey().'/cmi';
    $other = User::factory()->administrador()->create();

    $this->actingAs($this->superadmin)->get($url)->assertOk();
    $this->actingAs($other)->get($url)->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'cmi')->count())->toBe(1);
});

it('muestra el estado de un proyecto archivado sin semáforo', function (): void {
    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->manager)->get('/proyectos/'.$archived->getKey().'/cmi')
        ->assertOk()
        ->assertSee('Archivado')
        ->assertSee('no se evalúa el semáforo');
});

it('muestra al Superadmin el portafolio con conteos y proyectos con alertas', function (): void {
    $late = Project::factory()->create(['manager_id' => (string) $this->manager->getKey(), 'name' => 'Proyecto Tardío']);
    $late->timestamps = false;
    $late->forceFill(['created_at' => CarbonImmutable::now('UTC')->subDays(70)])->save();
    Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->superadmin)->get('/cmi')
        ->assertOk()
        ->assertSee('Cuadro de mando del portafolio')
        ->assertSee('3 proyectos')
        ->assertSee('Proyectos por fase')
        ->assertSee('Gerente Uno')
        ->assertSee('Proyecto Tardío')
        ->assertSee('/proyectos/'.$late->getKey().'/cmi', false);
});

it('muestra estados vacíos del portafolio', function (): void {
    Project::query()->delete();
    $this->actingAs($this->superadmin)->get('/cmi')->assertOk()->assertSee('Aún no hay proyectos en el portafolio');

    $fresh = Project::factory()->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->actingAs($this->superadmin)->get('/cmi')->assertSee('Ningún proyecto activo tiene alertas');
    expect($fresh->exists)->toBeTrue();
});

it('niega el CMI del portafolio a los Administradores y lo audita', function (): void {
    $this->actingAs($this->manager)->get('/cmi')->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'cmi')->count())->toBe(1);
});

it('enlaza el CMI desde el panel, la navegación y la ficha del proyecto', function (): void {
    $this->actingAs($this->superadmin)->get('/panel')->assertSee('/cmi', false);
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())
        ->assertSee('/proyectos/'.$this->project->getKey().'/cmi', false);
    $this->actingAs($this->manager)->get('/panel')->assertDontSee('Cuadro de mando del portafolio');
});
