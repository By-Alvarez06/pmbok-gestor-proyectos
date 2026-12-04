<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\LessonLearned;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
    $this->base = '/proyectos/'.$this->id.'/seguimiento/lecciones';
    $this->valid = ['title' => 'Revisiones semanales', 'description' => 'Evitaron retrabajo.', 'category' => 'funciono', 'domain' => 'entrega'];
});

it('muestra el estado vacío y el formulario al gerente', function (): void {
    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('Lecciones aprendidas')->assertSee('Aún no hay lecciones')->assertSee('Nueva lección');
});

it('valida en línea y registra lecciones listadas con autor y fecha', function (): void {
    $this->actingAs($this->manager)->post($this->base, [])->assertSessionHasErrors(['title', 'description', 'category']);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'domain' => 'otro'])->assertSessionHasErrors('domain');

    $this->actingAs($this->manager)->post($this->base, $this->valid)->assertRedirect($this->base);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'title' => 'Sin pruebas previas', 'category' => 'no_funciono']);

    $this->actingAs($this->manager)->get($this->base)->assertSee('Revisiones semanales')->assertSee('Qué funcionó')->assertSee($this->manager->name)->assertSee(now()->format('Y-m-d'));
});

it('filtra por categoría', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'title' => 'Sin pruebas previas', 'category' => 'no_funciono']);

    $this->actingAs($this->manager)->get($this->base.'?categoria=no_funciono')->assertSee('Sin pruebas previas')->assertDontSee('Revisiones semanales');
    $this->actingAs($this->manager)->get($this->base.'?categoria=xx')->assertOk()->assertSee('Revisiones semanales');
});

it('edita y elimina una lección', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $lesson = LessonLearned::query()->firstOrFail();

    $this->actingAs($this->manager)->get($this->base.'?editar='.$lesson->getKey())->assertSee('Editar lección')->assertSee('Cancelar edición')->assertSee('data-confirm-dialog="confirm-lesson-dialog"', false);
    $this->actingAs($this->manager)->put($this->base.'/'.$lesson->getKey(), [...$this->valid, 'title' => 'Revisiones diarias'])->assertRedirect($this->base);
    expect($lesson->refresh()->title)->toBe('Revisiones diarias');

    $this->actingAs($this->manager)->delete($this->base.'/'.$lesson->getKey())->assertRedirect($this->base);
    expect(LessonLearned::query()->count())->toBe(0);
});

it('permite registrar lecciones durante la Ejecución', function (): void {
    $execution = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->manager)->post('/proyectos/'.$execution->getKey().'/seguimiento/lecciones', $this->valid)->assertRedirect();

    expect(LessonLearned::query()->where('project_id', (string) $execution->getKey())->count())->toBe(1);
});

it('niega la escritura a otros usuarios, audita el 403 y aísla lecciones de otros proyectos', function (): void {
    $other = User::factory()->administrador()->create();
    $foreign = LessonLearned::factory()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($this->superadmin)->post($this->base, $this->valid)->assertForbidden();
    $this->actingAs($this->manager)->put($this->base.'/'.$foreign->getKey(), $this->valid)->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_control')->count())->toBe(2);
});

it('queda en solo lectura con una solicitud de paso pendiente', function (): void {
    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('solicitud de paso de fase pendiente')->assertDontSee('Nueva lección');
    $this->actingAs($this->manager)->from($this->base)->post($this->base, $this->valid)->assertSessionHasErrors('control');
});

it('completa el entregable de riesgos, cambios y lecciones al sumar lección y riesgo', function (): void {
    RiskTracking::factory()->create(['project_id' => $this->id]);

    $this->actingAs($this->manager)->post($this->base, $this->valid);

    expect(collect($this->project->refresh()->deliverableStates())->pluck('completed')->filter()->all())->toHaveCount(1);
});
