<?php

declare(strict_types=1);

use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use App\Services\ClosureApprovalGuard;
use App\Services\ClosureConditions;
use App\Services\ClosureDeliverableSync;
use App\Services\DeliverableAcceptanceService;
use App\Services\LessonLearnedService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function closureDone(Project $project, string $code): bool
{
    $template = PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail();

    return (bool) ($project->refresh()->deliverableStates()[(string) $template->getKey()]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->sync = app(ClosureDeliverableSync::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => closureSnapshots([['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web']]),
    ]);
    $this->id = (string) $this->project->getKey();
});

it('completa cie-aceptacion-informe-final con entregables aceptados, sin cambios pendientes e informe', function (): void {
    $done = fn (): bool => $this->sync->completeness($this->project)['cie-aceptacion-informe-final']['done'];

    expect($done())->toBeFalse();
    ProjectDeliverable::factory()->create(['project_id' => $this->id, 'scope_item_id' => 'sc1', 'name' => 'Portal web', 'status' => DeliverableAcceptanceStatus::Aceptado->value]);
    expect($done())->toBeFalse();
    ClosureReport::factory()->create(['project_id' => $this->id]);
    expect($done())->toBeTrue();
});

it('completa cie-lecciones-aprendidas con al menos una lección y consolidación válida', function (): void {
    $done = fn (): bool => $this->sync->completeness($this->project)['cie-lecciones-aprendidas']['done'];
    $conditions = app(ClosureConditions::class);

    expect($done())->toBeFalse();
    LessonLearned::factory()->create(['project_id' => $this->id]);
    expect($done())->toBeFalse();
    LessonConsolidation::factory()->create(['project_id' => $this->id, 'fingerprint' => $conditions->fingerprint($this->project)]);
    expect($done())->toBeTrue();

    LessonLearned::factory()->create(['project_id' => $this->id]);
    expect($done())->toBeFalse();
});

it('solo recalcula en Cierre con el proyecto activo', function (): void {
    ClosureReport::factory()->create(['project_id' => $this->id]);
    $other = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();
    $archived = Project::factory()->archived()->create();

    $this->sync->recalculate($other, null, 'prueba');
    $this->sync->recalculate($archived, null, 'prueba');
    expect($other->refresh()->deliverableStates())->toBe([])
        ->and($archived->refresh()->deliverableStates())->toBe([]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    expect(closureDone($this->project, 'cie-aceptacion-informe-final'))->toBeFalse()
        ->and($this->project->refresh()->deliverableStates())->toHaveCount(2);
});

it('se recalcula al aceptar entregables y al cambiar lecciones', function (): void {
    ClosureReport::factory()->create(['project_id' => $this->id]);
    $acceptance = app(DeliverableAcceptanceService::class);
    $deliverable = $acceptance->list($this->project)[0];

    $acceptance->present($this->manager, $this->project, $deliverable);
    $acceptance->decide($this->manager, $this->project, $deliverable->refresh(), 'aceptado', 'Cliente');
    expect(closureDone($this->project, 'cie-aceptacion-informe-final'))->toBeTrue();

    $acceptance->reopen($this->manager, $this->project, $deliverable->refresh(), 'Hallazgo');
    expect(closureDone($this->project, 'cie-aceptacion-informe-final'))->toBeFalse();

    $lesson = app(LessonLearnedService::class)->create($this->manager, $this->project, ['title' => 'Algo', 'description' => 'x', 'category' => 'funciono']);
    expect($lesson->project_id)->toBe($this->id)
        ->and($this->project->refresh()->deliverableStates())->not->toBe([]);
});

it('la barrera rechaza el cierre con condiciones incumplidas y las lista', function (): void {
    $guard = app(ClosureApprovalGuard::class);

    expect($guard->phase())->toBe(ProjectPhase::Cierre)
        ->and(fn () => $guard->assertCanLeave($this->project))->toThrow(DomainException::class, 'Portal web');

    ProjectDeliverable::factory()->create(['project_id' => $this->id, 'scope_item_id' => 'sc1', 'name' => 'Portal web', 'status' => DeliverableAcceptanceStatus::Aceptado->value]);
    ClosureReport::factory()->create(['project_id' => $this->id]);
    LessonLearned::factory()->create(['project_id' => $this->id]);
    LessonConsolidation::factory()->create(['project_id' => $this->id, 'fingerprint' => app(ClosureConditions::class)->fingerprint($this->project)]);

    expect(fn () => $guard->assertCanLeave($this->project))->not->toThrow(DomainException::class);
});
