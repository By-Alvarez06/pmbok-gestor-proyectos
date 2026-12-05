<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\ClosureReport;
use App\Models\LessonConsolidation;
use App\Models\LessonLearned;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosureConditions;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('ejecuta el flujo completo de fases desde Inicio hasta Cierre archivado con bloqueo de faltantes, rechazo, aprobación y retroceso', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();

    $superadmin = User::factory()->superadmin()->create(['name' => 'Líder PMO']);
    $manager = User::factory()->administrador()->create(['name' => 'Gerente Alpha']);

    $project = Project::factory()->create([
        'code' => 'PMBOK-500',
        'name' => 'Sistema Core PMBOK',
        'manager_id' => (string) $manager->getKey(),
    ]);

    $inicioRequired = PhaseDeliverableTemplate::query()
        ->where('phase', ProjectPhase::Inicio->value)
        ->where('is_required', true)
        ->orderBy('sort_order')
        ->get();

    // Faltan entregables obligatorios: intentar solicitar paso devuelve error de dominio
    $this->actingAs($manager)
        ->from('/proyectos/'.$project->getKey())
        ->post('/proyectos/'.$project->getKey().'/transiciones', [
            'comment' => 'Intento sin completar entregables obligatorios.',
        ])
        ->assertSessionHasErrors('transition');

    // Completa todos los entregables obligatorios de Inicio
    foreach ($inicioRequired as $template) {
        if (PhaseEngineService::isManaged($template)) {
            $this->actingAs($manager)
                ->patch('/proyectos/'.$project->getKey().'/entregables/'.$template->getKey(), ['completed' => '1'])
                ->assertSessionHasErrors('transition');
            app(PhaseEngineService::class)->syncManagedDeliverable($project->fresh(), $template->code, true, $manager, 'Sincronizado', 'prueba');

            continue;
        }

        $this->actingAs($manager)
            ->patch('/proyectos/'.$project->getKey().'/entregables/'.$template->getKey(), [
                'completed' => '1',
                'evidence_note' => 'Evidencia verificada en comité.',
            ])
            ->assertRedirect('/proyectos/'.$project->getKey());
    }

    // Solicita paso a Planificación
    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/transiciones', [
            'comment' => 'Se completaron todos los entregables de Inicio.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $pending = PhaseTransition::query()
        ->where('project_id', (string) $project->getKey())
        ->where('status', PhaseTransitionStatus::Pendiente->value)
        ->first();
    expect($pending)->not->toBeNull();

    // Superadmin rechaza primero
    $this->actingAs($superadmin)
        ->post('/proyectos/'.$project->getKey().'/transiciones/'.$pending?->getKey().'/rechazar', [
            'comment' => 'Adjuntar referencia exacta del acta firmada.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Inicio);

    // Gerente reenvía solicitud y Superadmin aprueba hacia Planificación
    $this->actingAs($manager)
        ->post('/proyectos/'.$project->getKey().'/transiciones', [
            'comment' => 'Referencia incorporada correctamente.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $pending2 = PhaseTransition::query()
        ->where('project_id', (string) $project->getKey())
        ->where('status', PhaseTransitionStatus::Pendiente->value)
        ->first();

    $this->actingAs($superadmin)
        ->post('/proyectos/'.$project->getKey().'/transiciones/'.$pending2?->getKey().'/aprobar', [
            'comment' => 'Inicio aprobado formalmente.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    $project->refresh();
    expect($project->current_phase)->toBe(ProjectPhase::Planificacion);

    // Superadmin ejecuta retroceso excepcional a Inicio y luego vuelve hasta Cierre
    $this->actingAs($superadmin)
        ->post('/proyectos/'.$project->getKey().'/transiciones/retroceder', [
            'comment' => 'Corrección excepcional de alcance preliminar aprobada por PMO.',
        ])
        ->assertRedirect('/proyectos/'.$project->getKey());

    expect($project->fresh()?->current_phase)->toBe(ProjectPhase::Inicio);

    foreach (ProjectPhase::ordered() as $phase) {
        $required = PhaseDeliverableTemplate::query()
            ->where('phase', $phase->value)
            ->where('is_required', true)
            ->get();

        foreach ($required as $template) {
            if (PhaseEngineService::isManaged($template)) {
                app(PhaseEngineService::class)->syncManagedDeliverable($project->fresh(), $template->code, true, $manager, 'Sincronizado', 'prueba');

                continue;
            }

            $this->actingAs($manager)
                ->patch('/proyectos/'.$project->getKey().'/entregables/'.$template->getKey(), [
                    'completed' => '1',
                    'evidence_note' => 'Completado para '.$phase->label(),
                ])
                ->assertRedirect('/proyectos/'.$project->getKey());
        }

        if ($phase === ProjectPhase::Cierre) {
            // La barrera de cierre (spec 009) exige informe final y lecciones consolidadas.
            ClosureReport::factory()->create(['project_id' => (string) $project->getKey()]);
            LessonLearned::factory()->create(['project_id' => (string) $project->getKey()]);
            LessonConsolidation::factory()->create([
                'project_id' => (string) $project->getKey(),
                'fingerprint' => app(ClosureConditions::class)->fingerprint($project),
            ]);
        }

        $this->actingAs($manager)
            ->post('/proyectos/'.$project->getKey().'/transiciones', [
                'comment' => 'Solicitando aprobación de '.$phase->label(),
            ])
            ->assertRedirect('/proyectos/'.$project->getKey());

        $transition = PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', PhaseTransitionStatus::Pendiente->value)
            ->first();

        $this->actingAs($superadmin)
            ->post('/proyectos/'.$project->getKey().'/transiciones/'.$transition?->getKey().'/aprobar', [
                'comment' => 'Paso formal aprobado para '.$phase->label(),
            ])
            ->assertRedirect('/proyectos/'.$project->getKey());
    }

    $project->refresh();
    expect($project->status)->toBe(ProjectStatus::Archivado);

    // Un proyecto archivado bloquea ediciones operativas (403)
    $this->actingAs($manager)
        ->put('/proyectos/'.$project->getKey(), ['summary' => 'Edición prohibida'])
        ->assertForbidden();

    expect(AuditLog::query()->where('action', 'phase_transition.approved')->count())->toBe(6);
});

it('devuelve 404 si se intenta aprobar o rechazar una transición que pertenece a otro proyecto', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();

    $projectA = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $projectB = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);

    $transitionB = PhaseTransition::query()->create([
        'project_id' => (string) $projectB->getKey(),
        'transition_type' => 'avance',
        'from_phase' => ProjectPhase::Inicio->value,
        'to_phase' => ProjectPhase::Planificacion->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => (string) $manager->getKey(),
        'requested_by_name' => $manager->name,
        'request_comment' => 'Solicitud del proyecto B',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($superadmin)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones/'.$transitionB->getKey().'/aprobar', [
            'comment' => 'No corresponde al proyecto A',
        ])
        ->assertNotFound();

    $this->actingAs($superadmin)
        ->post('/proyectos/'.$projectA->getKey().'/transiciones/'.$transitionB->getKey().'/rechazar', [
            'comment' => 'No corresponde al proyecto A',
        ])
        ->assertNotFound();
});
