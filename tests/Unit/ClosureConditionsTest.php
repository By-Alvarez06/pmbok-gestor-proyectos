<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\ProjectPhase;
use App\Enums\RiskTrackingStatus;
use App\Models\ChangeRequest;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\RiskTracking;
use App\Services\ClosureConditions;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->conditions = app(ClosureConditions::class);
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create([
        'closed_phase_snapshots' => closureSnapshots([
            ['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web'],
            ['id' => 'sc2', 'code' => '1.2', 'name' => 'App móvil'],
        ]),
    ]);
    $this->id = (string) $this->project->getKey();
});

it('considera pendiente un elemento de alcance sin entregable o sin aceptar', function (): void {
    $result = $this->conditions->evaluate($this->project);
    expect($result['deliverables']['met'])->toBeFalse()
        ->and(array_column($result['deliverables']['pending'], 'status'))->toBe(['Sin entregable', 'Sin entregable']);

    ProjectDeliverable::factory()->create(['project_id' => $this->id, 'scope_item_id' => 'sc1', 'name' => 'Portal web', 'status' => DeliverableAcceptanceStatus::Aceptado->value]);
    ProjectDeliverable::factory()->create(['project_id' => $this->id, 'scope_item_id' => 'sc2', 'name' => 'App móvil', 'status' => DeliverableAcceptanceStatus::Presentado->value]);

    $result = $this->conditions->evaluate($this->project);
    expect($result['deliverables']['pending'])->toBe([['name' => 'App móvil', 'status' => 'Presentado']]);

    ProjectDeliverable::query()->where('scope_item_id', 'sc2')->update(['status' => DeliverableAcceptanceStatus::Aceptado->value]);
    expect($this->conditions->evaluate($this->project)['deliverables']['met'])->toBeTrue();
});

it('cumple vacíamente la condición de entregables con alcance vacío', function (): void {
    $empty = Project::factory()->inPhase(ProjectPhase::Cierre)->create(['closed_phase_snapshots' => closureSnapshots([])]);

    expect($this->conditions->evaluate($empty)['deliverables']['met'])->toBeTrue();
});

it('exige que no haya solicitudes de cambio pendientes', function (): void {
    ChangeRequest::factory()->create(['project_id' => $this->id, 'status' => ChangeRequestStatus::Aprobada->value]);
    expect($this->conditions->evaluate($this->project)['changes']['met'])->toBeTrue();

    ChangeRequest::factory()->pending()->create(['project_id' => $this->id, 'title' => 'Ampliar módulo']);
    $result = $this->conditions->evaluate($this->project);
    expect($result['changes']['met'])->toBeFalse()
        ->and($result['changes']['pending'])->toBe([['title' => 'Ampliar módulo']]);
});

it('exige informe final y consolidación válida', function (): void {
    $result = $this->conditions->evaluate($this->project);
    expect($result['report']['met'])->toBeFalse()
        ->and($result['lessons']['met'])->toBeFalse()
        ->and($result['blocking_met'])->toBeFalse();

    ClosureReport::factory()->create(['project_id' => $this->id]);
    LessonLearned::factory()->create(['project_id' => $this->id]);
    LessonConsolidation::factory()->create(['project_id' => $this->id, 'fingerprint' => $this->conditions->fingerprint($this->project)]);

    $result = $this->conditions->evaluate($this->project);
    expect($result['report']['met'])->toBeTrue()
        ->and($result['lessons'])->toBe(['met' => true, 'count' => 1, 'confirmed' => true]);
});

it('lista los riesgos abiertos solo como aviso', function (): void {
    RiskTracking::factory()->create(['project_id' => $this->id, 'description' => 'Proveedor único', 'status' => RiskTrackingStatus::Vigilado->value]);
    RiskTracking::factory()->create(['project_id' => $this->id, 'status' => RiskTrackingStatus::Cerrado->value]);
    RiskTracking::factory()->create(['project_id' => $this->id, 'status' => RiskTrackingStatus::Mitigado->value]);

    $result = $this->conditions->evaluate($this->project);
    expect($result['risks']['warning'])->toBe([['description' => 'Proveedor único', 'status' => 'Vigilado']])
        ->and($result['blocking_met'])->toBeFalse();
});

it('la huella de las lecciones cambia con alta, edición, borrado y marca de compartida', function (): void {
    $empty = $this->conditions->fingerprint($this->project);
    $lesson = LessonLearned::factory()->create(['project_id' => $this->id]);
    $created = $this->conditions->fingerprint($this->project);
    expect($created)->not->toBe($empty);

    $lesson->update(['shared' => true]);
    $shared = $this->conditions->fingerprint($this->project);
    expect($shared)->not->toBe($created);

    sleep(1);
    $lesson->update(['title' => 'Otro título']);
    expect($this->conditions->fingerprint($this->project))->not->toBe($shared);

    $lesson->delete();
    expect($this->conditions->fingerprint($this->project))->toBe($empty);
});

it('devuelve condiciones incumplidas sin línea base', function (): void {
    $bare = Project::factory()->inPhase(ProjectPhase::Cierre)->create();

    expect($this->conditions->evaluate($bare)['deliverables']['met'])->toBeTrue();
});
