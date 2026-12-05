<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Services\ClosureGuard;
use App\Services\ExecutionGuard;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function pendingFrom(Project $project, ProjectPhase $from): void
{
    PhaseTransition::query()->create([
        'project_id' => (string) $project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => $from->value,
        'to_phase' => $from->next()?->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);
}

it('ClosureGuard permite escribir en Cierre con proyecto activo y sin solicitud pendiente', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Cierre)->create();

    expect(fn () => app(ClosureGuard::class)->assertWritable($project))->not->toThrow(DomainException::class);
});

it('ClosureGuard rechaza archivado, otras fases y solicitud pendiente', function (): void {
    $guard = app(ClosureGuard::class);

    expect(fn () => $guard->assertWritable(Project::factory()->archived()->create()))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $guard->assertWritable(Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create()))->toThrow(DomainException::class, 'Cierre');

    $project = Project::factory()->inPhase(ProjectPhase::Cierre)->create();
    pendingFrom($project, ProjectPhase::Cierre);

    expect(fn () => $guard->assertWritable($project))->toThrow(DomainException::class, 'pendiente');
});

it('ExecutionGuard::assertWritableThroughClosure admite Ejecución, Seguimiento y control y Cierre', function (): void {
    $guard = app(ExecutionGuard::class);

    foreach ([ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre] as $phase) {
        expect(fn () => $guard->assertWritableThroughClosure(Project::factory()->inPhase($phase)->create()))->not->toThrow(DomainException::class);
    }

    expect(fn () => $guard->assertWritableThroughClosure(Project::factory()->inPhase(ProjectPhase::Planificacion)->create()))->toThrow(DomainException::class, 'Cierre')
        ->and(fn () => $guard->assertWritableThroughClosure(Project::factory()->archived()->create()))->toThrow(DomainException::class, 'archivado');

    $project = Project::factory()->inPhase(ProjectPhase::Cierre)->create();
    pendingFrom($project, ProjectPhase::Cierre);
    expect(fn () => $guard->assertWritableThroughClosure($project))->toThrow(DomainException::class, 'pendiente');
});

it('ExecutionGuard::assertWritable sigue cerrado en Cierre', function (): void {
    expect(fn () => app(ExecutionGuard::class)->assertWritable(Project::factory()->inPhase(ProjectPhase::Cierre)->create()))->toThrow(DomainException::class);
});
