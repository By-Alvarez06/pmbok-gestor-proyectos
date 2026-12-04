<?php

declare(strict_types=1);

use App\Contracts\PhaseSnapshotContributor;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('evalúa entregables obligatorios, bloquea solicitud con pendientes y avanza guardando snapshot inmutable', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $superadmin = User::factory()->superadmin()->create(['name' => 'Líder PMO']);
    $manager = User::factory()->administrador()->create(['name' => 'Gerente Uno']);
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $engine = new PhaseEngineService(new AuditService);
    $readiness = $engine->evaluate($project);

    expect($readiness->currentPhase)->toBe(ProjectPhase::Inicio)
        ->and($readiness->requiredTotal)->toBe(3)
        ->and($readiness->requiredCompleted)->toBe(0)
        ->and($readiness->canRequestAdvance)->toBeFalse();

    // No puede solicitar paso mientras existan entregables obligatorios pendientes
    expect(static fn (): PhaseTransition => $engine->requestTransition($manager, $project, 'Intento anticipado'))
        ->toThrow(DomainException::class);

    // Completa todos los entregables obligatorios de Inicio
    $inicioTemplates = PhaseDeliverableTemplate::query()
        ->where('phase', ProjectPhase::Inicio->value)
        ->where('is_active', true)
        ->get();

    completeCurrentPhaseDeliverables($engine, $manager, $project, 'Documento cargado v1');

    $ready = $engine->evaluate($project);
    expect($ready->requiredCompleted)->toBe(3)
        ->and($ready->missingRequired)->toBeEmpty()
        ->and($ready->canRequestAdvance)->toBeTrue();

    // Envía solicitud de paso
    $transition = $engine->requestTransition($manager, $project, 'Todos los entregables de inicio están completos.');
    expect($transition->status)->toBe(PhaseTransitionStatus::Pendiente)
        ->and($transition->from_phase)->toBe(ProjectPhase::Inicio)
        ->and($transition->to_phase)->toBe(ProjectPhase::Planificacion)
        ->and($transition->transition_type)->toBe(PhaseTransitionType::Avance);

    // Bloquea editar entregables o enviar solicitud duplicada mientras está pendiente
    $manualInicio = PhaseDeliverableTemplate::factory()->create([
        'code' => 'ini-manual-opcional',
        'phase' => ProjectPhase::Inicio->value,
        'is_required' => false,
    ]);
    expect(static fn (): Project => $engine->toggleDeliverable($manager, $project, $manualInicio, true))
        ->toThrow(DomainException::class)
        ->and(static fn (): PhaseTransition => $engine->requestTransition($manager, $project, 'Solicitud duplicada'))
        ->toThrow(DomainException::class);

    // Rechaza primero y verifica que permanece en Inicio e inmutabilidad del registro rechazado
    $rejected = $engine->rejectTransition($superadmin, $transition, 'Falta firma del sponsor en el acta.');
    $project->refresh();
    expect($rejected->status)->toBe(PhaseTransitionStatus::Rechazada)
        ->and($project->current_phase)->toBe(ProjectPhase::Inicio)
        ->and(static fn (): bool => $rejected->update(['decision_comment' => 'Editado']))
        ->toThrow(LogicException::class)
        ->and(static fn (): ?bool => $rejected->delete())
        ->toThrow(LogicException::class);

    // Reenvía solicitud y aprueba paso hacia Planificación
    $secondRequest = $engine->requestTransition($manager, $project, 'Firma del sponsor incorporada.');
    $approved = $engine->approveTransition($superadmin, $secondRequest, 'Aprobado el paso a Planificación.');

    $project->refresh();
    expect($approved->status)->toBe(PhaseTransitionStatus::Aprobada)
        ->and($project->current_phase)->toBe(ProjectPhase::Planificacion)
        ->and($project->closedPhaseSnapshots())->toHaveKey(ProjectPhase::Inicio->value);

    // Añadir un entregable obligatorio a Inicio NO altera el snapshot cerrado, pero añadirlo a Planificación sí exige completarlo
    $newInicio = PhaseDeliverableTemplate::factory()->create([
        'code' => 'ini-nuevo-requisito',
        'phase' => ProjectPhase::Inicio->value,
        'is_required' => true,
        'is_active' => true,
    ]);
    $newPlan = PhaseDeliverableTemplate::factory()->create([
        'code' => 'pla-nuevo-requisito',
        'phase' => ProjectPhase::Planificacion->value,
        'is_required' => true,
        'is_active' => true,
    ]);

    $planReadiness = $engine->evaluate($project);
    expect($planReadiness->phasesSummary[0]['state'])->toBe('completed')
        ->and($planReadiness->phasesSummary[0]['snapshot']['deliverables'])->toHaveCount(4) // 3 semilla + el opcional manual creado arriba
        ->and($planReadiness->requiredTotal)->toBe(5) // 4 obligatorios semilla + 1 nuevo en Planificación (el opcional no bloquea)
        ->and($newInicio->code)->toBe('ini-nuevo-requisito')
        ->and($newPlan->code)->toBe('pla-nuevo-requisito');
});

it('permite retroceso excepcional desde fase posterior a Inicio, bloquea desde Inicio y archiva al aprobar Cierre', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $engine = new PhaseEngineService(new AuditService);

    // No se puede retroceder desde Inicio
    expect(static fn (): PhaseTransition => $engine->rollbackPhase($superadmin, $project, 'Intento de retroceso inválido'))
        ->toThrow(DomainException::class);

    // Avanza hasta Planificación
    completeCurrentPhaseDeliverables($engine, $manager, $project);
    $req1 = $engine->requestTransition($manager, $project, 'Listo Inicio');
    $engine->approveTransition($superadmin, $req1, 'Aprobado');
    $project->refresh();

    // Retrocede excepcionalmente a Inicio
    $rollback = $engine->rollbackPhase($superadmin, $project, 'Se requiere ajustar el sponsor antes de planificar.');
    $project->refresh();
    expect($rollback->transition_type)->toBe(PhaseTransitionType::Retroceso)
        ->and($rollback->from_phase)->toBe(ProjectPhase::Planificacion)
        ->and($rollback->to_phase)->toBe(ProjectPhase::Inicio)
        ->and($project->current_phase)->toBe(ProjectPhase::Inicio);

    // Recorre las fases hasta Cierre y aprueba cierre final
    foreach ([ProjectPhase::Inicio, ProjectPhase::Planificacion, ProjectPhase::Ejecucion, ProjectPhase::SeguimientoControl, ProjectPhase::Cierre] as $phase) {
        completeCurrentPhaseDeliverables($engine, $manager, $project, 'Completado');

        $req = $engine->requestTransition($manager, $project, 'Solicitud de paso desde '.$phase->label());
        $engine->approveTransition($superadmin, $req, 'Aprobación de '.$phase->label());
        $project->refresh();
    }

    expect($project->status)->toBe(ProjectStatus::Archivado)
        ->and($project->closed_at)->not->toBeNull();

    // Proyecto archivado bloquea modificaciones
    $anyTemplate = PhaseDeliverableTemplate::query()->first();
    expect(static fn (): Project => $engine->toggleDeliverable($manager, $project, $anyTemplate, false))
        ->toThrow(DomainException::class)
        ->and(AuditLog::query()->where('action', 'phase_transition.rolled_back')->exists())->toBeTrue();
});

it('sincroniza entregables gestionados, omite plantillas inactivas o de otra fase y audita solo los cambios', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $engine = new PhaseEngineService(new AuditService);
    $charterTemplate = PhaseDeliverableTemplate::query()->where('code', 'ini-acta-constitucion')->firstOrFail();

    expect($engine->syncManagedDeliverable($project, 'ini-acta-constitucion', true, $manager, 'Acta lista', 'prueba'))->toBeTrue();
    $project->refresh();
    $state = $project->deliverableStates()[(string) $charterTemplate->getKey()];
    expect($state['completed'])->toBeTrue()
        ->and($state['managed'])->toBeTrue()
        ->and($state['evidence_note'])->toBe('Acta lista');

    // Sin cambios: no escribe ni audita de nuevo
    expect($engine->syncManagedDeliverable($project, 'ini-acta-constitucion', true, $manager, 'Acta lista', 'prueba'))->toBeFalse()
        ->and(AuditLog::query()->where('action', 'project.deliverable_synced')->count())->toBe(1);

    // Desmarcar sin actor deja constancia del sistema
    expect($engine->syncManagedDeliverable($project, 'ini-acta-constitucion', false, null, 'Acta incompleta', 'prueba'))->toBeTrue();
    $project->refresh();
    expect($project->deliverableStates()[(string) $charterTemplate->getKey()]['completed'])->toBeFalse();

    // Plantilla inactiva o proyecto en otra fase: se omite
    PhaseDeliverableTemplate::query()->where('code', 'ini-registro-interesados')->update(['is_active' => false]);
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $manager->getKey()]);
    expect($engine->syncManagedDeliverable($project, 'ini-registro-interesados', true, $manager, 'X', 'prueba'))->toBeFalse()
        ->and($engine->syncManagedDeliverable($planning, 'ini-acta-constitucion', true, $manager, 'X', 'prueba'))->toBeFalse()
        ->and(static fn (): bool => $engine->syncManagedDeliverable($project, 'cie-aceptacion-informe-final', true, $manager, 'X', 'prueba'))
        ->toThrow(DomainException::class);
});

it('rechaza el marcado manual de entregables gestionados por el sistema', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $engine = new PhaseEngineService(new AuditService);

    foreach (PhaseEngineService::MANAGED_TEMPLATE_CODES as $code) {
        $template = PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail();
        expect(static fn (): Project => $engine->toggleDeliverable($manager, $project, $template, true))
            ->toThrow(DomainException::class, 'se actualiza automáticamente');
    }
});

it('guarda los artefactos de los contribuyentes de la fase cerrada en su instantánea', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $contributor = new class implements PhaseSnapshotContributor
    {
        public function phase(): ProjectPhase
        {
            return ProjectPhase::Inicio;
        }

        public function snapshot(Project $project): array
        {
            return ['charter' => ['objective' => 'Objetivo congelado']];
        }
    };

    $engine = new PhaseEngineService(new AuditService, [$contributor]);
    completeCurrentPhaseDeliverables($engine, $manager, $project);

    expect($engine->hasPendingTransition($project))->toBeFalse();
    $request = $engine->requestTransition($manager, $project, 'Inicio completo');
    expect($engine->hasPendingTransition($project))->toBeTrue();
    $engine->approveTransition($superadmin, $request, 'Aprobado');

    $project->refresh();
    expect($project->closedPhaseSnapshots()['inicio']['artifacts']['charter']['objective'])->toBe('Objetivo congelado');
});
