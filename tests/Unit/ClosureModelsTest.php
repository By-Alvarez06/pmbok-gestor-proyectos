<?php

declare(strict_types=1);

use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use MongoDB\Driver\Exception\BulkWriteException;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('crea el informe, la consolidación y la marca de compartida con sus relaciones', function (): void {
    $report = ClosureReport::factory()->create();
    $consolidation = LessonConsolidation::factory()->create();
    $shared = LessonLearned::factory()->create(['shared' => true]);
    $private = LessonLearned::factory()->create();

    expect($report->generation)->toBe(1)
        ->and($report->project)->toBeInstanceOf(Project::class)
        ->and($consolidation->project)->toBeInstanceOf(Project::class)
        ->and($consolidation->lessons_count)->toBe(1)
        ->and($shared->shared)->toBeTrue()
        ->and($private->shared)->toBeFalse();
});

it('limita a uno el informe y la consolidación por proyecto', function (): void {
    $id = (string) Project::factory()->create()->getKey();
    ClosureReport::factory()->create(['project_id' => $id]);
    LessonConsolidation::factory()->create(['project_id' => $id]);

    expect(fn () => ClosureReport::factory()->create(['project_id' => $id]))->toThrow(BulkWriteException::class)
        ->and(fn () => LessonConsolidation::factory()->create(['project_id' => $id]))->toThrow(BulkWriteException::class);
});
