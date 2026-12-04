<?php

declare(strict_types=1);

use App\Enums\LessonCategory;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;
use App\Services\LessonLearnedService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(LessonLearnedService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
    $this->data = ['title' => 'Revisiones semanales', 'description' => 'Las revisiones cortas evitaron retrabajo.', 'category' => 'funciono', 'domain' => 'entrega'];
});

it('crea una lección con autor y la audita', function (): void {
    $lesson = $this->service->create($this->manager, $this->project, $this->data, '127.0.0.1');

    expect($lesson->category)->toBe(LessonCategory::Funciono)
        ->and($lesson->domain)->toBe('entrega')
        ->and($lesson->created_by)->toBe((string) $this->manager->getKey())
        ->and($lesson->created_by_name)->toBe($this->manager->name)
        ->and(AuditLog::query()->where('action', 'lesson_learned.created')->where('entity_type', 'lesson_learned')->count())->toBe(1);
});

it('acepta lecciones en Ejecución y en Seguimiento y control, pero no en otras fases', function (): void {
    $execution = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create();

    expect($this->service->create($this->manager, $execution, $this->data))->toBeInstanceOf(LessonLearned::class)
        ->and(fn () => $this->service->create($this->manager, $planning, $this->data))->toThrow(DomainException::class, 'Ejecución');
});

it('rechaza datos inválidos', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, [...$this->data, ...$override]))->toThrow(DomainException::class, $message);
})->with([
    'sin título' => [['title' => ' '], 'título'],
    'sin descripción' => [['description' => ''], 'descripción'],
    'categoría inválida' => [['category' => 'otra'], 'categoría'],
    'dominio inválido' => [['domain' => 'inexistente'], 'dominio'],
]);

it('guarda el dominio como opcional', function (): void {
    $lesson = $this->service->create($this->manager, $this->project, [...$this->data, 'domain' => '']);

    expect($lesson->domain)->toBeNull();
});

it('edita una lección y audita solo lo modificado', function (): void {
    $lesson = $this->service->create($this->manager, $this->project, $this->data);

    $this->service->update($this->manager, $this->project, $lesson, [...$this->data, 'title' => 'Revisiones diarias', 'category' => 'recomendacion']);
    $log = AuditLog::query()->where('action', 'lesson_learned.updated')->firstOrFail();

    expect($lesson->refresh()->title)->toBe('Revisiones diarias')
        ->and($lesson->category)->toBe(LessonCategory::Recomendacion)
        ->and($log->old_values)->toMatchArray(['title' => 'Revisiones semanales', 'category' => 'funciono'])
        ->and($log->new_values)->toMatchArray(['title' => 'Revisiones diarias', 'category' => 'recomendacion']);

    $this->service->update($this->manager, $this->project, $lesson, [...$this->data, 'title' => 'Revisiones diarias', 'category' => 'recomendacion']);
    expect(AuditLog::query()->where('action', 'lesson_learned.updated')->count())->toBe(1);
});

it('borra una lección y lo audita', function (): void {
    $lesson = $this->service->create($this->manager, $this->project, $this->data);

    $this->service->delete($this->manager, $this->project, $lesson);

    expect(LessonLearned::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'lesson_learned.deleted')->count())->toBe(1);
});

it('lista las lecciones con filtro opcional por categoría', function (): void {
    $this->service->create($this->manager, $this->project, [...$this->data, 'title' => 'A']);
    $this->service->create($this->manager, $this->project, [...$this->data, 'title' => 'B', 'category' => 'no_funciono']);
    LessonLearned::factory()->create();

    $titles = static fn (array $lessons): array => array_map(static fn (LessonLearned $lesson): string => $lesson->title, $lessons);

    expect($titles($this->service->list($this->project)))->toBe(['B', 'A'])
        ->and($titles($this->service->list($this->project, 'no_funciono')))->toBe(['B'])
        ->and($this->service->list($this->project, 'otra'))->toBe([]);
});

it('rechaza lecciones de otro proyecto y bloquea la escritura con archivo o solicitud pendiente', function (): void {
    $foreign = LessonLearned::factory()->create();
    $archived = Project::factory()->archived()->create();

    expect(fn () => $this->service->update($this->manager, $this->project, $foreign, $this->data))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->delete($this->manager, $this->project, $foreign))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->create($this->manager, $archived, $this->data))->toThrow(DomainException::class, 'archivado');
});

it('completa el entregable de la fase junto con un riesgo con seguimiento', function (): void {
    RiskTracking::factory()->create(['project_id' => $this->id]);
    $done = fn (): array => collect($this->project->refresh()->deliverableStates())->pluck('completed')->filter()->all();

    expect($done())->toBe([]);
    $lesson = $this->service->create($this->manager, $this->project, $this->data);
    expect($done())->toHaveCount(1);
    $this->service->delete($this->manager, $this->project, $lesson);
    expect($done())->toBe([]);
});
