<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosureConditions;
use App\Services\LessonConsolidationService;
use App\Services\LessonLearnedService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(LessonConsolidationService::class);
    $this->lessons = app(LessonLearnedService::class);
    $this->conditions = app(ClosureConditions::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Cierre)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->id = (string) $this->project->getKey();
});

it('confirma la consolidación con resumen, huella y auditoría', function (): void {
    LessonLearned::factory()->count(2)->create(['project_id' => $this->id]);

    $consolidation = $this->service->confirm($this->manager, $this->project, '  Haría las revisiones antes.  ', '127.0.0.1');

    expect($consolidation->summary)->toBe('Haría las revisiones antes.')
        ->and($consolidation->lessons_count)->toBe(2)
        ->and($consolidation->confirmed_by_name)->toBe($this->manager->name)
        ->and($this->service->isValid($this->project))->toBeTrue()
        ->and($this->service->current($this->project)?->getKey())->toBe($consolidation->getKey());

    $log = AuditLog::query()->where('action', 'lesson_consolidation.confirmed')->firstOrFail();
    expect($log->old_values)->toBeNull()
        ->and($log->new_values['lessons_count'])->toBe(2);
});

it('exige resumen y al menos una lección', function (): void {
    expect(fn () => $this->service->confirm($this->manager, $this->project, 'Resumen'))->toThrow(DomainException::class, 'al menos una lección');

    LessonLearned::factory()->create(['project_id' => $this->id]);
    expect(fn () => $this->service->confirm($this->manager, $this->project, '   '))->toThrow(DomainException::class, 'resumen');
});

it('reconfirmar reemplaza la consolidación anterior y audita el valor previo', function (): void {
    LessonLearned::factory()->create(['project_id' => $this->id]);
    $this->service->confirm($this->manager, $this->project, 'Primero');
    $this->service->confirm($this->manager, $this->project, 'Segundo');

    expect(LessonConsolidation::query()->count())->toBe(1)
        ->and($this->service->current($this->project)?->summary)->toBe('Segundo');

    $log = AuditLog::query()->where('action', 'lesson_consolidation.confirmed')->orderByDesc('_id')->firstOrFail();
    expect($log->old_values['summary'])->toBe('Primero');
});

it('cualquier cambio posterior de las lecciones invalida la consolidación y el entregable', function (): void {
    $lesson = $this->lessons->create($this->manager, $this->project, ['title' => 'A', 'description' => 'x', 'category' => 'funciono']);
    $this->service->confirm($this->manager, $this->project, 'Resumen');
    expect($this->service->isValid($this->project))->toBeTrue();

    $this->lessons->create($this->manager, $this->project, ['title' => 'B', 'description' => 'x', 'category' => 'funciono']);
    expect($this->service->isValid($this->project))->toBeFalse();

    $this->service->confirm($this->manager, $this->project, 'Resumen');
    $this->lessons->setShared($this->manager, $this->project, $lesson, true);
    expect($this->service->isValid($this->project))->toBeFalse();
});

it('marca y desmarca una lección como compartida y lo audita', function (): void {
    $lesson = LessonLearned::factory()->create(['project_id' => $this->id]);

    $this->lessons->setShared($this->manager, $this->project, $lesson, true, '127.0.0.1');
    expect($lesson->refresh()->shared)->toBeTrue();

    $log = AuditLog::query()->where('action', 'lesson_learned.updated')->firstOrFail();
    expect($log->old_values)->toBe(['shared' => false])
        ->and($log->new_values['shared'])->toBeTrue();

    $this->lessons->setShared($this->manager, $this->project, $lesson, false);
    expect($lesson->refresh()->shared)->toBeFalse();

    // Sin cambio no audita de nuevo
    $count = AuditLog::query()->where('action', 'lesson_learned.updated')->count();
    $this->lessons->setShared($this->manager, $this->project, $lesson, false);
    expect(AuditLog::query()->where('action', 'lesson_learned.updated')->count())->toBe($count);
});

it('rechaza compartir lecciones ajenas y bloquea con proyecto archivado, fuera de fase o con solicitud pendiente', function (): void {
    $foreign = LessonLearned::factory()->create();
    expect(fn () => $this->lessons->setShared($this->manager, $this->project, $foreign, true))->toThrow(DomainException::class, 'no pertenece');

    LessonLearned::factory()->create(['project_id' => $this->id]);
    expect(fn () => $this->service->confirm($this->manager, Project::factory()->archived()->create(), 'R'))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->confirm($this->manager, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(), 'R'))->toThrow(DomainException::class, 'Cierre');

    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::CierreFinal->value,
        'from_phase' => ProjectPhase::Cierre->value, 'to_phase' => null,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c', 'requested_at' => now('UTC'),
    ]);
    expect(fn () => $this->service->confirm($this->manager, $this->project, 'R'))->toThrow(DomainException::class, 'pendiente');
});
