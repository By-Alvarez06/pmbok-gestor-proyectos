<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->base = '/proyectos/'.$this->project->getKey().'/interesados';
    $this->data = ['name' => 'Luis Paz', 'role' => 'Sponsor', 'organization' => 'Rectorado', 'power' => 'alto', 'interest' => 'alto'];
});

it('muestra el estado vacío y permite registrar, editar y eliminar', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Aún no hay interesados registrados');

    $this->actingAs($this->manager)->get($this->base.'/crear')->assertOk()->assertSee('Registrar interesado');
    $this->actingAs($this->manager)->post($this->base, $this->data)->assertRedirect($this->base);

    $stakeholder = Stakeholder::query()->firstOrFail();
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Matriz de poder e interés')
        ->assertSee('Luis Paz')
        ->assertSee('<caption', false);

    $this->actingAs($this->manager)->get($this->base.'/'.$stakeholder->getKey().'/editar')->assertOk()->assertSee('Luis Paz');
    $this->actingAs($this->manager)->put($this->base.'/'.$stakeholder->getKey(), [...$this->data, 'interest' => 'bajo'])
        ->assertRedirect($this->base);
    expect($stakeholder->refresh()->interest->value)->toBe('bajo');

    $this->actingAs($this->manager)->delete($this->base.'/'.$stakeholder->getKey())->assertRedirect($this->base);
    expect(Stakeholder::query()->count())->toBe(0);
});

it('advierte un posible duplicado y lo acepta con confirmación', function (): void {
    Stakeholder::factory()->create(['project_id' => (string) $this->project->getKey(), 'name' => 'Luis Paz', 'organization' => 'Rectorado']);

    $this->actingAs($this->manager)->from($this->base.'/crear')->post($this->base, [...$this->data, 'name' => ' luis paz '])
        ->assertSessionHasErrors(['name', 'confirm_duplicate']);
    $this->actingAs($this->manager)->followingRedirects()->from($this->base.'/crear')->post($this->base, $this->data)
        ->assertSee('Registrar de todos modos')
        ->assertDontSee('posible_duplicado');

    $this->actingAs($this->manager)->post($this->base, [...$this->data, 'confirm_duplicate' => '1'])->assertRedirect($this->base);
    expect(Stakeholder::query()->count())->toBe(2);
});

it('devuelve 404 con un interesado de otro proyecto', function (): void {
    $foreign = Stakeholder::factory()->create();

    $this->actingAs($this->manager)->get($this->base.'/'.$foreign->getKey().'/editar')->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();
});

it('deniega y audita el acceso de otro gerente', function (): void {
    $other = User::factory()->administrador()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base, $this->data)->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'stakeholder')->count())->toBe(2);
});

it('muestra el registro al Superadmin en solo lectura', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    Stakeholder::factory()->create(['project_id' => (string) $this->project->getKey()]);

    $this->actingAs($superadmin)->get($this->base)->assertOk()->assertDontSee('Registrar interesado');
    $this->actingAs($superadmin)->post($this->base, $this->data)->assertForbidden();
});

it('enlaza los interesados con su número desde la ficha del proyecto', function (): void {
    Stakeholder::factory()->count(2)->create(['project_id' => (string) $this->project->getKey()]);

    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())
        ->assertOk()
        ->assertSee($this->base, false)
        ->assertSee('Interesados (2)');
});
