<?php

declare(strict_types=1);

use App\Contracts\PhaseApprovalGuard;
use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function denyingGuard(ProjectPhase $phase, bool &$deny): PhaseApprovalGuard
{
    return new class($phase, $deny) implements PhaseApprovalGuard
    {
        public function __construct(private readonly ProjectPhase $phase, private bool &$deny) {}

        public function phase(): ProjectPhase
        {
            return $this->phase;
        }

        public function assertCanLeave(Project $project): void
        {
            if ($this->deny) {
                throw new DomainException('Barrera: falta algo.');
            }
        }
    };
}

it('la barrera de la fase actual impide solicitar y aprobar, y conserva la solicitud pendiente', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $deny = true;
    $engine = new PhaseEngineService(new AuditService, [], [denyingGuard(ProjectPhase::Inicio, $deny)]);
    completeCurrentPhaseDeliverables($engine, $manager, $project);

    expect(fn () => $engine->requestTransition($manager, $project, 'Listo'))->toThrow(DomainException::class, 'Barrera');

    $deny = false;
    $transition = $engine->requestTransition($manager, $project, 'Listo');

    $deny = true;
    expect(fn () => $engine->approveTransition($superadmin, $transition, 'Ok'))->toThrow(DomainException::class, 'Barrera');
    $transition->refresh();
    $project->refresh();
    expect($transition->status)->toBe(PhaseTransitionStatus::Pendiente)
        ->and($project->current_phase)->toBe(ProjectPhase::Inicio);

    $deny = false;
    $engine->approveTransition($superadmin, $transition, 'Ok');
    expect($project->refresh()->current_phase)->toBe(ProjectPhase::Planificacion);
});

it('ignora las barreras de otras fases y funciona sin barreras', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $deny = true;
    $engine = new PhaseEngineService(new AuditService, [], [denyingGuard(ProjectPhase::Cierre, $deny)]);
    completeCurrentPhaseDeliverables($engine, $manager, $project);

    expect($engine->requestTransition($manager, $project, 'Listo'))->toBeInstanceOf(PhaseTransition::class);
});
