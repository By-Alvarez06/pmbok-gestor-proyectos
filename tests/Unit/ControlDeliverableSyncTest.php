<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\ProjectPhase;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Services\ControlDeliverableSync;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->sync = app(ControlDeliverableSync::class);
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();
    $this->id = (string) $this->project->getKey();
});

it('marca seg-valor-ganado-semaforos con al menos una medición guardada', function (): void {
    expect($this->sync->completeness($this->project)['seg-valor-ganado-semaforos']['done'])->toBeFalse();

    PerformanceMeasurement::factory()->create(['project_id' => $this->id]);

    expect($this->sync->completeness($this->project)['seg-valor-ganado-semaforos']['done'])->toBeTrue();
});

it('exige lección, cambio resuelto o riesgo con seguimiento y ninguna solicitud pendiente', function (): void {
    $done = fn (): bool => $this->sync->completeness($this->project)['seg-riesgos-cambios-lecciones']['done'];

    expect($done())->toBeFalse();

    LessonLearned::factory()->create(['project_id' => $this->id]);
    expect($done())->toBeFalse(); // falta cambio resuelto o riesgo

    RiskTracking::factory()->create(['project_id' => $this->id]);
    expect($done())->toBeTrue();

    $pending = ChangeRequest::factory()->pending()->create(['project_id' => $this->id]);
    expect($done())->toBeFalse(); // solicitud pendiente

    $pending->update(['status' => ChangeRequestStatus::Rechazada->value]);
    expect($done())->toBeTrue();
});

it('acepta un cambio resuelto en lugar de un riesgo', function (): void {
    LessonLearned::factory()->create(['project_id' => $this->id]);
    ChangeRequest::factory()->create(['project_id' => $this->id, 'status' => ChangeRequestStatus::Aprobada->value]);

    expect($this->sync->completeness($this->project)['seg-riesgos-cambios-lecciones']['done'])->toBeTrue();
});

it('solo sincroniza los entregables en Seguimiento y control con el proyecto activo', function (): void {
    PerformanceMeasurement::factory()->create(['project_id' => $this->id]);
    $execution = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();
    PerformanceMeasurement::factory()->create(['project_id' => (string) $execution->getKey()]);
    $archived = Project::factory()->archived()->create();

    $this->sync->recalculate($this->project, null, 'prueba');
    $this->sync->recalculate($execution, null, 'prueba');
    $this->sync->recalculate($archived, null, 'prueba');

    $states = static fn (Project $project): array => collect($project->refresh()->deliverableStates())->pluck('completed')->filter()->all();
    expect($states($this->project))->toHaveCount(1)
        ->and($states($execution))->toBe([])
        ->and($states($archived))->toBe([]);
});
