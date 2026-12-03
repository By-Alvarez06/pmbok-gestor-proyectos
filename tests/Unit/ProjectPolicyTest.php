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
