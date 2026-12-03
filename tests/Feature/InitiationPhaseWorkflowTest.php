<?php

declare(strict_types=1);

use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use App\Services\PhaseEngineService;
use Database\Factories\ProjectCharterFactory;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('lleva un proyecto de Inicio a Planificación sólo con acta, interesados y aprobación', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->create(['manager_id' => (string) $manager->getKey()]);
    $base = '/proyectos/'.$project->getKey();
    $actaTemplate = PhaseDeliverableTemplate::query()->where('code', 'ini-acta-constitucion')->firstOrFail();

    // El marcado manual de un entregable gestionado se rechaza
    $this->actingAs($manager)->patch($base.'/entregables/'.$actaTemplate->getKey(), ['completed' => '1'])
        ->assertSessionHasErrors('transition');
    $this->actingAs($manager)->get($base)->assertSee('Se actualiza automáticamente');

    // Acta, interesado y aprobación del sponsor
    $this->actingAs($manager)->put($base.'/acta', ProjectCharterFactory::completeContent())->assertRedirect();
    $this->actingAs($manager)->post($base.'/interesados', [
        'name' => 'María Torres', 'role' => 'Sponsor', 'contact' => 'maria@utpl.edu.ec', 'power' => 'alto', 'interest' => 'alto',
    ])->assertRedirect();
    $this->actingAs($superadmin)->post($base.'/acta/decision', [
        'decision' => 'aprobar', 'version' => 1, 'sponsor_name' => 'María Torres',
        'decided_on' => now()->format('Y-m-d'), 'comment' => 'Aprobada en comité.',
    ])->assertRedirect();

    // Solicitud de paso: bloquea acta e interesados mientras está pendiente
    $this->actingAs($manager)->post($base.'/transiciones', ['comment' => 'Inicio completo, pasamos a planificar.'])
        ->assertSessionHasNoErrors();
    $transition = PhaseTransition::query()->where('project_id', (string) $project->getKey())->firstOrFail();

    $this->actingAs($manager)->from($base.'/acta')->put($base.'/acta', [...ProjectCharterFactory::completeContent(), 'version' => 2, 'confirm_void_approval' => '1'])
        ->assertSessionHasErrors('initiation');
    $this->actingAs($manager)->from($base.'/interesados')->post($base.'/interesados', ['name' => 'Otro', 'role' => 'Usuario', 'power' => 'bajo', 'interest' => 'bajo'])
        ->assertSessionHasErrors('initiation');

    app(PhaseEngineService::class)->approveTransition($superadmin, $transition, 'Aprobado por la PMO.');
    $project->refresh();
    $artifacts = $project->closed_phase_snapshots['inicio']['artifacts'];

    expect($project->current_phase)->toBe(ProjectPhase::Planificacion)
        ->and($artifacts['charter']['status'])->toBe(CharterStatus::Aprobada->value)
        ->and($artifacts['charter']['approval']['sponsor_name'])->toBe('María Torres')
        ->and($artifacts['stakeholders'])->toHaveCount(1)
        ->and($artifacts['stakeholders'][0])->not->toHaveKey('contact')
        ->and(json_encode($artifacts))->not->toContain('maria@utpl.edu.ec');

    // Tras el paso: acta en solo lectura, interesados editables
    $this->actingAs($manager)->get($base.'/acta')->assertDontSee('Guardar acta');
    $this->actingAs($manager)->post($base.'/interesados', ['name' => 'Equipo TI', 'role' => 'Proveedor', 'power' => 'bajo', 'interest' => 'alto'])
        ->assertRedirect($base.'/interesados');
    $this->actingAs($manager)->get($base)->assertSee('Interesados registrados:');

    // Retroceso excepcional: el acta vuelve a ser editable y conserva su aprobación
    app(PhaseEngineService::class)->rollbackPhase($superadmin, $project->refresh(), 'Retroceso excepcional para ajustar el acta.');
    $this->actingAs($manager)->get($base.'/acta')->assertSee('Guardar acta')->assertSee('Anular aprobación y guardar');
    expect(ProjectCharter::query()->firstOrFail()->status)->toBe(CharterStatus::Aprobada);
});

it('bloquea acta e interesados en un proyecto archivado', function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $manager = User::factory()->administrador()->create();
    $project = Project::factory()->archived()->create(['manager_id' => (string) $manager->getKey()]);
    $base = '/proyectos/'.$project->getKey();

    $this->actingAs($manager)->put($base.'/acta', ['objective' => 'X'])->assertForbidden();
    $this->actingAs($manager)->post($base.'/interesados', ['name' => 'Ana', 'role' => 'R', 'power' => 'alto', 'interest' => 'alto'])->assertForbidden();
    $this->actingAs($manager)->get($base.'/acta')->assertOk()->assertDontSee('Guardar acta');
});
