<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
    $this->base = '/proyectos/'.$this->id.'/cierre/lecciones';
    $this->lesson = LessonLearned::factory()->create(['project_id' => $this->id, 'title' => 'Revisiones semanales']);
});

it('lista las lecciones con su marca y el formulario de confirmación', function (): void {
    $this->actingAs($this->manager)->get($this->base)->assertOk()
        ->assertSee('Revisiones semanales')
        ->assertSee('No compartida')
        ->assertSee('Confirmar consolidación')
        ->assertSee('La consolidación aún no está confirmada');
});

it('marca una lección como compartida y confirma la consolidación', function (): void {
    $this->actingAs($this->manager)->patch($this->base.'/'.$this->lesson->getKey().'/compartir', ['shared' => '1'])->assertRedirect($this->base);
    expect($this->lesson->refresh()->shared)->toBeTrue();

    $this->actingAs($this->manager)->post($this->base.'/confirmar', ['summary' => 'Haría las revisiones antes.'])->assertRedirect($this->base);
    expect(LessonConsolidation::query()->firstOrFail()->lessons_count)->toBe(1);

    $this->actingAs($this->manager)->get($this->base)->assertOk()
        ->assertSee('Compartida con el portafolio')
        ->assertSee('Consolidación confirmada')
        ->assertSee('Haría las revisiones antes.');
});

it('muestra el error del resumen en línea y no confirma sin él', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/confirmar', ['summary' => ''])->assertSessionHasErrors('summary');
    expect(LessonConsolidation::query()->count())->toBe(0);

    $this->actingAs($this->manager)->from($this->base)->post($this->base.'/confirmar', ['summary' => ''])->assertRedirect($this->base);
    $this->actingAs($this->manager)->get($this->base)->assertOk();
});

it('avisa de que la consolidación quedó desactualizada tras cambiar una lección', function (): void {
    $this->actingAs($this->manager)->post($this->base.'/confirmar', ['summary' => 'Resumen']);
    $this->actingAs($this->manager)->patch($this->base.'/'.$this->lesson->getKey().'/compartir', ['shared' => '1']);

    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('desactualizada');
});

it('niega compartir y confirmar a otro gerente y al Superadmin, que solo consulta', function (): void {
    $other = User::factory()->administrador()->create();
    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->patch($this->base.'/'.$this->lesson->getKey().'/compartir', ['shared' => '1'])->assertForbidden();

    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin)->post($this->base.'/confirmar', ['summary' => 'x'])->assertForbidden();
    $this->actingAs($admin)->get($this->base)->assertOk()->assertDontSee('Confirmar consolidación');
});

it('devuelve 404 si la lección es de otro proyecto', function (): void {
    $foreign = LessonLearned::factory()->create();

    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/compartir', ['shared' => '1'])->assertNotFound();
});
