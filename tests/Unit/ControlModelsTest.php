<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use App\Enums\LessonCategory;
use App\Enums\RiskTrackingStatus;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\RiskTracking;
use MongoDB\Driver\Exception\BulkWriteException;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('crea los modelos de seguimiento con sus enums y relaciones', function (): void {
    $change = ChangeRequest::factory()->pending()->create();
    $risk = RiskTracking::factory()->create();
    $lesson = LessonLearned::factory()->create();
    $measurement = PerformanceMeasurement::factory()->create();
    $version = BaselineVersion::factory()->create();

    expect($change->type)->toBe(ChangeRequestType::Costo)
        ->and($change->status)->toBe(ChangeRequestStatus::Pendiente)
        ->and($change->status->isResolved())->toBeFalse()
        ->and(ChangeRequestStatus::Aprobada->isResolved())->toBeTrue()
        ->and($change->type->section())->toBe('cost')
        ->and($risk->status)->toBe(RiskTrackingStatus::Identificado)
        ->and($lesson->category)->toBe(LessonCategory::Recomendacion)
        ->and($lesson->category->label())->toBe('Recomendación')
        ->and($measurement->cpi)->toBe(0.8889)
        ->and($version->number)->toBe(2);

    foreach ([$change, $risk, $lesson, $measurement, $version] as $model) {
        expect($model->project)->toBeInstanceOf(Project::class);
    }
});

it('define la sección de la línea base de cada tipo de cambio', function (): void {
    expect(array_map(static fn (ChangeRequestType $type): string => $type->section(), ChangeRequestType::cases()))->toBe(['scope', 'schedule', 'cost'])
        ->and(array_map(static fn (ChangeRequestType $type): string => $type->label(), ChangeRequestType::cases()))->toBe(['Alcance', 'Cronograma', 'Costo'])
        ->and(ChangeRequestStatus::Borrador->label())->toBe('Borrador')
        ->and(RiskTrackingStatus::Materializado->label())->toBe('Materializado')
        ->and(LessonCategory::NoFunciono->label())->toBe('Qué no funcionó');
});

it('impide dos versiones con el mismo número en un proyecto', function (): void {
    $project = Project::factory()->create();
    BaselineVersion::factory()->create(['project_id' => (string) $project->getKey(), 'number' => 2]);

    expect(fn () => BaselineVersion::factory()->create(['project_id' => (string) $project->getKey(), 'number' => 2]))
        ->toThrow(BulkWriteException::class);

    BaselineVersion::factory()->create(['project_id' => (string) Project::factory()->create()->getKey(), 'number' => 2]);
    expect(BaselineVersion::query()->count())->toBe(2);
});

it('exige riesgo único del plan por proyecto pero admite varios riesgos nuevos', function (): void {
    $id = (string) Project::factory()->create()->getKey();
    RiskTracking::factory()->create(['project_id' => $id, 'risk_id' => 'r1', 'source' => 'plan']);
    RiskTracking::factory()->count(2)->create(['project_id' => $id, 'risk_id' => null]);

    expect(fn () => RiskTracking::factory()->create(['project_id' => $id, 'risk_id' => 'r1', 'source' => 'plan']))
        ->toThrow(BulkWriteException::class)
        ->and(RiskTracking::query()->where('project_id', $id)->count())->toBe(3);
});
