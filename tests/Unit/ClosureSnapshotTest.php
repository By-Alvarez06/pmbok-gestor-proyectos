<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Services\ClosureSnapshot;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->snapshot = app(ClosureSnapshot::class);
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create();
    $this->id = (string) $this->project->getKey();
});

it('contribuye a la instantánea de la fase de Cierre', function (): void {
    expect($this->snapshot->phase())->toBe(ProjectPhase::Cierre);
});

it('congela un resumen vacío cuando no hay informe, lecciones ni consolidación', function (): void {
    expect($this->snapshot->snapshot($this->project))->toBe(['report' => null, 'lessons' => [], 'summary' => null]);
});

it('congela el informe de la última generación, las lecciones con su marca y el resumen general', function (): void {
    ClosureReport::factory()->create(['project_id' => $this->id, 'generation' => 3, 'generated_by_name' => 'Gerente', 'cost' => ['original_budget' => 1.0, 'current_budget' => 2.0, 'actual_cost' => 3.0, 'variance' => -1.0, 'cpi' => null]]);
    LessonLearned::factory()->create(['project_id' => $this->id, 'title' => 'Compartida', 'category' => 'funciono', 'domain' => 'entrega', 'shared' => true, 'created_by_name' => 'Ana']);
    LessonLearned::factory()->create(['project_id' => $this->id, 'title' => 'Privada', 'shared' => false]);
    LessonLearned::factory()->create();
    LessonConsolidation::factory()->create(['project_id' => $this->id, 'summary' => 'Haría más pruebas.', 'confirmed_by_name' => 'Gerente', 'lessons_count' => 2]);

    $data = $this->snapshot->snapshot($this->project);

    expect($data['report'])->toMatchArray(['generation' => 3, 'generated_by_name' => 'Gerente'])
        ->and($data['report']['cost']['actual_cost'])->toBe(3.0)
        ->and($data['report'])->not->toHaveKey('project_id')
        ->and($data['lessons'])->toHaveCount(2)
        ->and($data['lessons'][0])->toBe(['title' => 'Compartida', 'description' => $data['lessons'][0]['description'], 'category' => 'funciono', 'domain' => 'entrega', 'shared' => true, 'author' => 'Ana'])
        ->and($data['lessons'][1]['shared'])->toBeFalse()
        ->and($data['summary'])->toMatchArray(['text' => 'Haría más pruebas.', 'confirmed_by_name' => 'Gerente', 'lessons_count' => 2]);
});
