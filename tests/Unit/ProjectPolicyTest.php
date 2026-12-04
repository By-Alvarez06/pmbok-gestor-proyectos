<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('autoriza al gerente asignado a ver y gestionar su proyecto pero bloquea proyectos ajenos', function (): void {
    $policy = new ProjectPolicy;

    $managerA = User::factory()->administrador()->create();
    $managerB = User::factory()->administrador()->create();

    $projectA = Project::factory()->create(['manager_id' => (string) $managerA->getKey()]);
    $projectB = Project::factory()->create(['manager_id' => (string) $managerB->getKey()]);

    expect($policy->viewAny($managerA))->toBeTrue()
        ->and($policy->create($managerA))->toBeFalse()
        ->and($policy->view($managerA, $projectA))->toBeTrue()
        ->and($policy->manage($managerA, $projectA))->toBeTrue()
        ->and($policy->view($managerA, $projectB))->toBeFalse()
        ->and($policy->manage($managerA, $projectB))->toBeFalse();
});

it('permite al Superadmin consultar todos los proyectos en modo lectura y crear proyectos', function (): void {
    $policy = new ProjectPolicy;

    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    expect($policy->viewAny($superadmin))->toBeTrue()
        ->and($policy->create($superadmin))->toBeTrue()
        ->and($policy->view($superadmin, $project))->toBeTrue()
        ->and($policy->manage($superadmin, $project))->toBeFalse();
});

it('deniega cualquier acceso a usuarios desactivados', function (): void {
    $policy = new ProjectPolicy;

    $inactiveManager = User::factory()->administrador()->inactive()->create();
    $project = Project::factory()->create(['manager_id' => (string) $inactiveManager->getKey()]);

    expect($policy->viewAny($inactiveManager))->toBeFalse()
        ->and($policy->view($inactiveManager, $project))->toBeFalse()
        ->and($policy->manage($inactiveManager, $project))->toBeFalse();
});

it('autoriza update, reviewPhaseTransition y rollbackPhase solo al Superadmin en proyectos activos y bloquea proyectos archivados', function (): void {
    $policy = new ProjectPolicy;

    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();

    $activeInicio = Project::factory()->inPhase(ProjectPhase::Inicio)->create([
        'manager_id' => (string) $manager->getKey(),
    ]);
    $activePlanificacion = Project::factory()->inPhase(ProjectPhase::Planificacion)->create([
        'manager_id' => (string) $manager->getKey(),
    ]);
    $archived = Project::factory()->archived()->create([
        'manager_id' => (string) $manager->getKey(),
    ]);

    expect($policy->update($superadmin, $activeInicio))->toBeTrue()
        ->and($policy->update($manager, $activeInicio))->toBeFalse()
        ->and($policy->reviewPhaseTransition($superadmin, $activeInicio))->toBeTrue()
        ->and($policy->reviewPhaseTransition($manager, $activeInicio))->toBeFalse()
        ->and($policy->rollbackPhase($superadmin, $activeInicio))->toBeFalse()
        ->and($policy->rollbackPhase($superadmin, $activePlanificacion))->toBeTrue()
        ->and($policy->rollbackPhase($manager, $activePlanificacion))->toBeFalse()
        ->and($policy->view($superadmin, $archived))->toBeTrue()
        ->and($policy->view($manager, $archived))->toBeTrue()
        ->and($policy->update($superadmin, $archived))->toBeFalse()
        ->and($policy->manage($manager, $archived))->toBeFalse()
        ->and($policy->reviewPhaseTransition($superadmin, $archived))->toBeFalse()
        ->and($policy->rollbackPhase($superadmin, $archived))->toBeFalse();
});

it('permite editar el acta solo al gerente asignado de un proyecto activo en Inicio', function (): void {
    $policy = new ProjectPolicy;

    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $otherManager = User::factory()->administrador()->create();
    $inicio = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $manager->getKey()]);
    $archived = Project::factory()->archived()->create(['manager_id' => (string) $manager->getKey()]);

    expect($policy->editCharter($manager, $inicio))->toBeTrue()
        ->and($policy->editCharter($manager, $planning))->toBeFalse()
        ->and($policy->editCharter($manager, $archived))->toBeFalse()
        ->and($policy->editCharter($otherManager, $inicio))->toBeFalse()
        ->and($policy->editCharter($superadmin, $inicio))->toBeFalse();
});

it('permite registrar la decisión del sponsor solo al Superadmin activo sobre proyectos activos en Inicio', function (): void {
    $policy = new ProjectPolicy;

    $superadmin = User::factory()->superadmin()->create();
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $manager = User::factory()->administrador()->create();
    $inicio = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $manager->getKey()]);
    $archived = Project::factory()->archived()->create(['manager_id' => (string) $manager->getKey()]);

    expect($policy->recordSponsorDecision($superadmin, $inicio))->toBeTrue()
        ->and($policy->recordSponsorDecision($inactiveSuperadmin, $inicio))->toBeFalse()
        ->and($policy->recordSponsorDecision($manager, $inicio))->toBeFalse()
        ->and($policy->recordSponsorDecision($superadmin, $planning))->toBeFalse()
        ->and($policy->recordSponsorDecision($superadmin, $archived))->toBeFalse();
});

it('permite editar el plan solo al gerente asignado de un proyecto activo en Planificación', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $manager->getKey()]);
    $initiation = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $policy = new ProjectPolicy;

    expect($policy->editPlan($manager, $planning))->toBeTrue()
        ->and($policy->editPlan($manager, $initiation))->toBeFalse()
        ->and($policy->editPlan($other, $planning))->toBeFalse()
        ->and($policy->editPlan($superadmin, $planning))->toBeFalse()
        ->and($policy->editPlan($manager, Project::factory()->archived()->create(['manager_id' => (string) $manager->getKey()])))->toBeFalse();
});

it('permite editar la ejecución solo al gerente asignado en Ejecución y Seguimiento y control', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();
    $mine = ['manager_id' => (string) $manager->getKey()];
    $policy = new ProjectPolicy;

    expect($policy->editExecution($manager, Project::factory()->inPhase(ProjectPhase::Ejecucion)->create($mine)))->toBeTrue()
        ->and($policy->editExecution($manager, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine)))->toBeTrue()
        ->and($policy->editExecution($manager, Project::factory()->inPhase(ProjectPhase::Planificacion)->create($mine)))->toBeFalse()
        ->and($policy->editExecution($manager, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
        ->and($policy->editExecution($other, Project::factory()->inPhase(ProjectPhase::Ejecucion)->create($mine)))->toBeFalse()
        ->and($policy->editExecution($superadmin, Project::factory()->inPhase(ProjectPhase::Ejecucion)->create($mine)))->toBeFalse()
        ->and($policy->editExecution($manager, Project::factory()->archived()->create($mine)))->toBeFalse();
});

it('limita el CMI del portafolio al Superadmin activo', function (): void {
    $policy = new ProjectPolicy;

    expect($policy->viewPortfolioCmi(User::factory()->superadmin()->create()))->toBeTrue()
        ->and($policy->viewPortfolioCmi(User::factory()->superadmin()->inactive()->create()))->toBeFalse()
        ->and($policy->viewPortfolioCmi(User::factory()->administrador()->create()))->toBeFalse();
});

it('permite editar el seguimiento y control solo al gerente asignado en Seguimiento y control', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();
    $mine = ['manager_id' => (string) $manager->getKey()];
    $policy = new ProjectPolicy;

    expect($policy->editControl($manager, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine)))->toBeTrue()
        ->and($policy->editControl($manager, Project::factory()->inPhase(ProjectPhase::Ejecucion)->create($mine)))->toBeFalse()
        ->and($policy->editControl($manager, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
        ->and($policy->editControl($other, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine)))->toBeFalse()
        ->and($policy->editControl($superadmin, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine)))->toBeFalse()
        ->and($policy->editControl($manager, Project::factory()->archived()->create($mine)))->toBeFalse();
});

it('permite decidir solicitudes de cambio solo al Superadmin activo en Seguimiento y control', function (): void {
    $manager = User::factory()->administrador()->create();
    $mine = ['manager_id' => (string) $manager->getKey()];
    $policy = new ProjectPolicy;
    $control = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine);

    expect($policy->decideChange(User::factory()->superadmin()->create(), $control))->toBeTrue()
        ->and($policy->decideChange(User::factory()->superadmin()->inactive()->create(), $control))->toBeFalse()
        ->and($policy->decideChange($manager, $control))->toBeFalse()
        ->and($policy->decideChange(User::factory()->superadmin()->create(), Project::factory()->inPhase(ProjectPhase::Ejecucion)->create($mine)))->toBeFalse()
        ->and($policy->decideChange(User::factory()->superadmin()->create(), Project::factory()->archived()->create($mine)))->toBeFalse();
});

it('permite editar el cierre solo al gerente asignado en Cierre', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();
    $mine = ['manager_id' => (string) $manager->getKey()];
    $policy = new ProjectPolicy;

    expect($policy->editClosure($manager, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeTrue()
        ->and($policy->editClosure($manager, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create($mine)))->toBeFalse()
        ->and($policy->editClosure($other, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
        ->and($policy->editClosure($superadmin, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
        ->and($policy->editClosure($manager, Project::factory()->archived()->create($mine)))->toBeFalse();
});

it('permite mantener entregables y lecciones en Ejecución, Seguimiento y control y Cierre', function (): void {
    $manager = User::factory()->administrador()->create();
    $other = User::factory()->administrador()->create();
    $mine = ['manager_id' => (string) $manager->getKey()];
    $policy = new ProjectPolicy;

    foreach (['editDeliverables', 'editLessons'] as $ability) {
        foreach ([ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre] as $phase) {
            expect($policy->{$ability}($manager, Project::factory()->inPhase($phase)->create($mine)))->toBeTrue();
        }

        expect($policy->{$ability}($manager, Project::factory()->inPhase(ProjectPhase::Planificacion)->create($mine)))->toBeFalse()
            ->and($policy->{$ability}($other, Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
            ->and($policy->{$ability}(User::factory()->superadmin()->create(), Project::factory()->inPhase(ProjectPhase::Cierre)->create($mine)))->toBeFalse()
            ->and($policy->{$ability}($manager, Project::factory()->archived()->create($mine)))->toBeFalse();
    }
});
