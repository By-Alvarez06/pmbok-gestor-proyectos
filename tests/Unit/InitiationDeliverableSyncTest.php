<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InitiationDeliverableSync;
use App\Services\PhaseEngineService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

const INITIATION_CODES = ['ini-acta-constitucion', 'ini-registro-interesados', 'ini-aprobacion-sponsor'];

/**
 * @return array<string, bool>
 */
function initiationStates(Project $project): array
{
    $project->refresh();
    $states = $project->deliverableStates();
    $result = [];

    foreach (INITIATION_CODES as $code) {
        $id = (string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey();
        $result[$code] = (bool) ($states[$id]['completed'] ?? false);
    }

    return $result;
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->sync = new InitiationDeliverableSync(new PhaseEngineService(new AuditService));
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->create(['manager_id' => (string) $this->manager->getKey()]);
});

it('deja los tres entregables pendientes sin acta ni interesados', function (): void {
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(initiationStates($this->project))->toBe([
        'ini-acta-constitucion' => false,
        'ini-registro-interesados' => false,
        'ini-aprobacion-sponsor' => false,
    ]);
});

it('completa acta e interesados con acta lista y un interesado, sin aprobación del sponsor', function (): void {
    ProjectCharter::factory()->ready()->create(['project_id' => (string) $this->project->getKey()]);
    Stakeholder::factory()->create(['project_id' => (string) $this->project->getKey()]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(initiationStates($this->project))->toBe([
        'ini-acta-constitucion' => true,
        'ini-registro-interesados' => true,
        'ini-aprobacion-sponsor' => false,
    ]);
});

it('completa los tres con acta aprobada y es idempotente', function (): void {
    ProjectCharter::factory()->approved()->create(['project_id' => (string) $this->project->getKey()]);
    Stakeholder::factory()->create(['project_id' => (string) $this->project->getKey()]);

    $this->sync->recalculate($this->project, $this->manager, 'prueba');
    $auditCount = AuditLog::query()->where('action', 'project.deliverable_synced')->count();
    $this->sync->recalculate($this->project, $this->manager, 'prueba');

    expect(initiationStates($this->project))->each->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project.deliverable_synced')->count())->toBe($auditCount);
});

it('descarta marcas manuales previas que no respaldan los artefactos reales', function (): void {
    $states = [];
    foreach (INITIATION_CODES as $code) {
        $id = (string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey();
        $states[$id] = ['completed' => true, 'evidence_note' => 'Marcado a mano en la 003'];
    }
    $this->project->update(['deliverable_states' => $states]);

    $this->sync->recalculate($this->project, null, 'migracion_004');

    expect(initiationStates($this->project))->each->toBeFalse()
        ->and(AuditLog::query()->where('action', 'project.deliverable_synced')->where('actor_id', null)->count())->toBe(3);
});

it('no toca proyectos fuera de Inicio', function (): void {
    $planning = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->sync->recalculate($planning, $this->manager, 'prueba');

    expect($planning->fresh()?->deliverableStates())->toBe([])
        ->and(AuditLog::query()->count())->toBe(0);
});
