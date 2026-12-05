<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\ChangeRequest;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\PhaseTransition;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\ClosureConditions;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->manager = User::factory()->administrador()->create();
    $this->project = reportProject();
    $this->project->update(['manager_id' => (string) $this->manager->getKey()]);
    $this->base = '/proyectos/'.$this->project->getKey();
    $this->id = (string) $this->project->getKey();
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2026-10-01', 'end_date' => '2026-12-10', 'progress' => 100, 'status' => 'hecha']);
});

/** Deja las cuatro condiciones cumplidas usando las rutas de la aplicación. */
function completeClosure(object $test): void
{
    $test->actingAs($test->manager)->get($test->base.'/ejecucion/entregables')->assertOk();
    foreach (ProjectDeliverable::query()->where('project_id', $test->id)->get() as $deliverable) {
        $deliverable->update(['status' => DeliverableAcceptanceStatus::Presentado->value]);
        $test->actingAs($test->manager)->patch($test->base.'/ejecucion/entregables/'.$deliverable->getKey().'/decision', ['decision' => 'aceptado', 'decided_by' => 'Cliente'])->assertRedirect();
    }

    $test->actingAs($test->manager)->post($test->base.'/cierre/informe')->assertRedirect();
    $test->actingAs($test->manager)->post($test->base.'/seguimiento/lecciones', ['title' => 'Revisiones', 'description' => 'Ayudaron.', 'category' => 'funciono'])->assertRedirect();
    $lesson = LessonLearned::query()->where('project_id', $test->id)->firstOrFail();
    $test->actingAs($test->manager)->patch($test->base.'/cierre/lecciones/'.$lesson->getKey().'/compartir', ['shared' => '1'])->assertRedirect();
    $test->actingAs($test->manager)->post($test->base.'/cierre/lecciones/confirmar', ['summary' => 'Haría más pruebas.'])->assertRedirect();
}

it('no permite solicitar el cierre con condiciones incumplidas y lista lo que falta', function (): void {
    $response = $this->actingAs($this->manager)->post($this->base.'/transiciones', ['comment' => 'Intento prematuro de cierre.']);

    $response->assertSessionHasErrors('transition');
    expect(PhaseTransition::query()->count())->toBe(0);
});

it('lleva el proyecto de Cierre a archivado con informe, lecciones y resumen congelados', function (): void {
    completeClosure($this);

    $this->actingAs($this->manager)->post($this->base.'/transiciones', ['comment' => 'Todo listo para cerrar.'])->assertSessionHasNoErrors();
    $transition = PhaseTransition::query()->where('project_id', $this->id)->firstOrFail();

    // Con la solicitud pendiente el cierre queda en solo lectura
    $this->actingAs($this->manager)->post($this->base.'/cierre/informe')->assertSessionHasErrors('closure');
    $this->actingAs($this->manager)->get($this->base.'/cierre')->assertOk()->assertSee('solicitud de cierre pendiente');

    app(PhaseEngineService::class)->approveTransition($this->superadmin, $transition, 'Cierre aprobado por la PMO.');
    $project = $this->project->refresh();
    $artifacts = $project->closed_phase_snapshots['cierre']['artifacts'];

    expect($project->status)->toBe(ProjectStatus::Archivado)
        ->and($artifacts['report']['generation'])->toBe(1)
        ->and($artifacts['report']['scope']['planned'])->toBe(2)
        ->and($artifacts['lessons'])->toHaveCount(1)
        ->and($artifacts['lessons'][0]['shared'])->toBeTrue()
        ->and($artifacts['summary']['text'])->toBe('Haría más pruebas.');

    // Archivado: toda escritura es 403 y la consulta sigue disponible
    $this->actingAs($this->manager)->post($this->base.'/cierre/informe')->assertForbidden();
    $this->actingAs($this->manager)->post($this->base.'/seguimiento/lecciones', ['title' => 'Tarde', 'description' => 'x', 'category' => 'funciono'])->assertForbidden();
    $this->actingAs($this->manager)->get($this->base.'/cierre/informe')->assertOk()->assertSee('archivado');
    $this->actingAs($this->superadmin)->get($this->base.'/cierre')->assertOk();
});

it('rechaza la aprobación si una condición se rompe entre la solicitud y la decisión', function (): void {
    completeClosure($this);
    $this->actingAs($this->manager)->post($this->base.'/transiciones', ['comment' => 'Todo listo para cerrar.']);
    $transition = PhaseTransition::query()->where('project_id', $this->id)->firstOrFail();

    ProjectDeliverable::query()->where('project_id', $this->id)->first()?->update(['status' => DeliverableAcceptanceStatus::EnTrabajo->value]);

    expect(fn () => app(PhaseEngineService::class)->approveTransition($this->superadmin, $transition, 'Aprobado.'))
        ->toThrow(DomainException::class, 'entregables sin aceptar');
    expect($transition->refresh()->status)->toBe(PhaseTransitionStatus::Pendiente)
        ->and($this->project->refresh()->status)->toBe(ProjectStatus::Activo)
        ->and($this->project->current_phase)->toBe(ProjectPhase::Cierre);
});

it('al rechazar el cierre el proyecto sigue en Cierre y editable', function (): void {
    completeClosure($this);
    $this->actingAs($this->manager)->post($this->base.'/transiciones', ['comment' => 'Todo listo para cerrar.']);
    $transition = PhaseTransition::query()->where('project_id', $this->id)->firstOrFail();

    $this->actingAs($this->superadmin)->post($this->base.'/transiciones/'.$transition->getKey().'/rechazar', ['comment' => 'Falta revisar el informe.'])->assertRedirect();

    expect($this->project->refresh()->current_phase)->toBe(ProjectPhase::Cierre)
        ->and($this->project->status)->toBe(ProjectStatus::Activo);
    $this->actingAs($this->manager)->post($this->base.'/cierre/informe')->assertRedirect();
});

it('un retroceso desde Cierre conserva informe y lecciones e invalida la consolidación al cambiar una lección', function (): void {
    completeClosure($this);

    $this->actingAs($this->superadmin)->post($this->base.'/transiciones/retroceder', ['comment' => 'Corrección excepcional aprobada por la PMO.'])->assertRedirect();
    $project = $this->project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::SeguimientoControl)
        ->and(ClosureReport::query()->count())->toBe(1)
        ->and(LessonLearned::query()->count())->toBe(1)
        ->and(LessonConsolidation::query()->count())->toBe(1)
        ->and(app(ClosureConditions::class)->consolidationIsValid($project))->toBeTrue();

    $lesson = LessonLearned::query()->firstOrFail();
    $this->actingAs($this->manager)->put($this->base.'/seguimiento/lecciones/'.$lesson->getKey(), ['title' => 'Revisiones semanales', 'description' => 'Ayudaron.', 'category' => 'funciono'])->assertRedirect();

    expect(app(ClosureConditions::class)->consolidationIsValid($project->refresh()))->toBeFalse();
});

it('el proyecto archivado sigue contando en el CMI del portafolio', function (): void {
    completeClosure($this);
    $this->actingAs($this->manager)->post($this->base.'/transiciones', ['comment' => 'Todo listo para cerrar.']);
    app(PhaseEngineService::class)->approveTransition($this->superadmin, PhaseTransition::query()->where('project_id', $this->id)->firstOrFail(), 'Aprobado.');

    $this->actingAs($this->superadmin)->get('/cmi')->assertOk()->assertSee('Archivado');
    expect(ChangeRequest::query()->where('project_id', $this->id)->count())->toBe(0);
});
