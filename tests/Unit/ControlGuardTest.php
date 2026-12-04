<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Services\ControlGuard;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('permite escribir en Seguimiento y control con proyecto activo y sin solicitud pendiente', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();

    expect(fn () => app(ControlGuard::class)->assertWritable($project))->not->toThrow(DomainException::class);
});

it('rechaza proyectos archivados, fases distintas y solicitudes de paso pendientes', function (): void {
    $guard = app(ControlGuard::class);

    expect(fn () => $guard->assertWritable(Project::factory()->archived()->create()))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $guard->assertWritable(Project::factory()->inPhase(ProjectPhase::Ejecucion)->create()))->toThrow(DomainException::class, 'Seguimiento y control');

    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create();
    PhaseTransition::query()->create([
        'project_id' => (string) $project->getKey(),
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    expect(fn () => $guard->assertWritable($project))->toThrow(DomainException::class, 'pendiente');
});
