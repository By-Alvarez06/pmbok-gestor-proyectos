<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonLibraryService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    $this->library = app(LessonLibraryService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->archived = Project::factory()->archived()->create(['code' => 'PRJ-A', 'name' => 'Portal A']);
    $this->other = Project::factory()->archived()->create(['code' => 'PRJ-B', 'name' => 'Portal B']);
    $this->active = Project::factory()->inPhase(ProjectPhase::Cierre)->create();

    $this->shared = LessonLearned::factory()->create(['project_id' => (string) $this->archived->getKey(), 'title' => 'Revisiones semanales', 'description' => 'Evitan retrabajo', 'category' => 'funciono', 'domain' => 'entrega', 'shared' => true]);
    $this->private = LessonLearned::factory()->create(['project_id' => (string) $this->archived->getKey(), 'title' => 'Privada', 'shared' => false]);
    $this->otherShared = LessonLearned::factory()->create(['project_id' => (string) $this->other->getKey(), 'title' => 'Automatizar pruebas', 'description' => 'CI desde el inicio', 'category' => 'recomendacion', 'domain' => 'planificacion', 'shared' => true]);
    $this->notArchived = LessonLearned::factory()->create(['project_id' => (string) $this->active->getKey(), 'title' => 'Aún abierta', 'shared' => true]);
});

it('entrega al gerente solo las lecciones compartidas de proyectos archivados', function (): void {
    $rows = $this->library->list($this->manager);

    expect(array_column($rows, 'title'))->toEqualCanonicalizing(['Revisiones semanales', 'Automatizar pruebas'])
        ->and($rows[0])->toHaveKeys(['title', 'description', 'category', 'domain', 'project_name', 'project_code', 'closed_at', 'author', 'shared']);
});

it('entrega al Superadmin todas las lecciones de proyectos archivados', function (): void {
    $rows = $this->library->list($this->superadmin);

    expect(array_column($rows, 'title'))->toEqualCanonicalizing(['Revisiones semanales', 'Privada', 'Automatizar pruebas']);
});

it('filtra por categoría, dominio y texto', function (): void {
    expect(array_column($this->library->list($this->manager, 'funciono'), 'title'))->toBe(['Revisiones semanales'])
        ->and(array_column($this->library->list($this->manager, null, 'planificacion'), 'title'))->toBe(['Automatizar pruebas'])
        ->and(array_column($this->library->list($this->manager, null, null, 'RETRABAJO'), 'title'))->toBe(['Revisiones semanales'])
        ->and($this->library->list($this->manager, null, null, 'inexistente'))->toBe([])
        ->and($this->library->list($this->manager, 'no-existe'))->toBe([]);
});

it('un proyecto retrocedido sale de la biblioteca', function (): void {
    $this->other->update(['status' => 'activo']);

    expect(array_column($this->library->list($this->manager), 'title'))->toBe(['Revisiones semanales']);
});

it('incluye el nombre y el código del proyecto de origen', function (): void {
    $row = collect($this->library->list($this->manager))->firstWhere('title', 'Automatizar pruebas');

    expect($row['project_name'])->toBe('Portal B')
        ->and($row['project_code'])->toBe('PRJ-B')
        ->and($row['shared'])->toBeTrue();
});
