<?php

declare(strict_types=1);

use App\Enums\DevelopmentApproach;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\PlanSection;
use App\Enums\ProjectPhase;
use App\Enums\RiskLevel;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use App\Services\ProjectPlanService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

function planDeliverableDone(Project $project, string $code): bool
{
    $id = (string) PhaseDeliverableTemplate::query()->where('code', $code)->firstOrFail()->getKey();

    return (bool) ($project->refresh()->deliverableStates()[$id]['completed'] ?? false);
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(ProjectPlanService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->add = fn (PlanSection $section, array $data) => $this->service->addItem($this->manager, $this->project, $section, $data);
});

it('define el enfoque con justificación, lo audita y completa su entregable', function (): void {
    $plan = $this->service->setApproach($this->manager, $this->project, DevelopmentApproach::Agil, '  Requisitos cambiantes  ');

    expect($plan->approach)->toBe(DevelopmentApproach::Agil)
        ->and($plan->approach_rationale)->toBe('Requisitos cambiantes')
        ->and($plan->version)->toBe(2)
        ->and(planDeliverableDone($this->project, 'pla-enfoque-desarrollo'))->toBeTrue()
        ->and(AuditLog::query()->where('action', 'project_plan.approach_set')->count())->toBe(1);
});

it('no vuelve a auditar un enfoque idéntico', function (): void {
    $this->service->setApproach($this->manager, $this->project, DevelopmentApproach::Agil, 'Motivo');
    $this->service->setApproach($this->manager, $this->project, DevelopmentApproach::Agil, 'Motivo');

    expect(AuditLog::query()->where('action', 'project_plan.approach_set')->count())->toBe(1);
});

it('exige código en predictivo y prioridad en ágil mediante las reglas de la sección', function (): void {
    $plan = ProjectPlan::factory()->create(['project_id' => (string) $this->project->getKey(), 'approach' => 'predictivo']);
    expect(PlanSection::Alcance->rules($plan)['code'][0])->toBe('required')
        ->and(PlanSection::Alcance->rules($plan)['priority'][0])->toBe('nullable');

    $plan->update(['approach' => 'agil']);
    expect(PlanSection::Alcance->rules($plan->refresh())['code'][0])->toBe('nullable')
        ->and(PlanSection::Alcance->rules($plan)['priority'][0])->toBe('required');
});

it('añade, edita y elimina elementos de alcance sincronizando el entregable y auditando', function (): void {
    $item = ($this->add)(PlanSection::Alcance, ['name' => ' Portal ', 'code' => '1.1', 'priority' => 'alta']);
    expect($item['name'])->toBe('Portal')
        ->and(planDeliverableDone($this->project, 'pla-alcance-edt-backlog'))->toBeTrue();

    $updated = $this->service->updateItem($this->manager, $this->project, PlanSection::Alcance, $item['id'], ['name' => 'Portal web', 'code' => '1.1', 'priority' => 'media']);
    expect($updated['name'])->toBe('Portal web');

    $this->service->deleteItem($this->manager, $this->project, PlanSection::Alcance, $item['id']);

    expect(planDeliverableDone($this->project, 'pla-alcance-edt-backlog'))->toBeFalse()
        ->and(AuditLog::query()->where('action', 'like', 'project_plan.item_%')->count())->toBe(3);
});

it('un hito toma como fin su inicio y una actividad normal exige fin', function (): void {
    $milestone = ($this->add)(PlanSection::Cronograma, ['name' => 'Hito', 'start_date' => '2027-03-01', 'is_milestone' => '1']);
    expect($milestone['end_date'])->toBe('2027-03-01')
        ->and($milestone['is_milestone'])->toBeTrue();

    expect(fn () => ($this->add)(PlanSection::Cronograma, ['name' => 'Sin fin', 'start_date' => '2027-03-01']))
        ->toThrow(DomainException::class, 'fecha de fin');
});

it('rechaza dependencias circulares y consigo misma y bloquea borrar con dependientes', function (): void {
    $a = ($this->add)(PlanSection::Cronograma, ['name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-05']);
    $b = ($this->add)(PlanSection::Cronograma, ['name' => 'B', 'start_date' => '2027-01-06', 'end_date' => '2027-01-10', 'depends_on' => [$a['id']]]);
    $plan = $this->service->find($this->project);

    expect($this->service->crossErrors(PlanSection::Cronograma, $plan, ['is_milestone' => false, 'end_date' => '2027-01-05', 'depends_on' => [$b['id']]], $a['id']))
        ->toHaveKey('depends_on')
        ->and($this->service->crossErrors(PlanSection::Cronograma, $plan, ['end_date' => '2027-01-05', 'depends_on' => [$a['id']]], $a['id']))
        ->toHaveKey('depends_on')
        ->and($this->service->crossErrors(PlanSection::Cronograma, $plan, ['end_date' => '2027-01-05', 'depends_on' => []], $a['id']))
        ->toBe([]);

    expect(fn () => $this->service->updateItem($this->manager, $this->project, PlanSection::Cronograma, $a['id'], ['name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-05', 'depends_on' => [$b['id']]]))
        ->toThrow(DomainException::class, 'ciclo')
        ->and(fn () => $this->service->deleteItem($this->manager, $this->project, PlanSection::Cronograma, $a['id']))
        ->toThrow(DomainException::class, 'dependen de ella B');
});

it('suma el presupuesto y completa el entregable solo con actividad y partida', function (): void {
    ($this->add)(PlanSection::Presupuesto, ['name' => 'Desarrollo', 'category' => 'personal', 'amount' => '1200.505']);
    ($this->add)(PlanSection::Presupuesto, ['name' => 'Licencias', 'category' => 'licencias', 'amount' => 300]);

    expect($this->service->find($this->project)->budgetTotal())->toBe(1500.51)
        ->and(planDeliverableDone($this->project, 'pla-cronograma-presupuesto'))->toBeFalse();

    ($this->add)(PlanSection::Cronograma, ['name' => 'Diseño', 'start_date' => '2027-01-01', 'end_date' => '2027-01-05']);

    expect(planDeliverableDone($this->project, 'pla-cronograma-presupuesto'))->toBeTrue();
});

it('calcula la severidad de un riesgo y su nivel', function (int $probability, int $impact, int $severity, string $level): void {
    $risk = ($this->add)(PlanSection::Riesgos, [
        'description' => 'Riesgo', 'probability' => (string) $probability, 'impact' => (string) $impact, 'response' => 'Mitigar', 'owner' => 'Ana',
    ]);

    expect($risk['severity'])->toBe($severity)
        ->and(RiskLevel::fromSeverity($risk['severity'])->value)->toBe($level);
})->with([
    [1, 1, 1, 'bajo'],
    [1, 5, 5, 'bajo'],
    [2, 4, 8, 'medio'],
    [3, 4, 12, 'medio'],
    [3, 5, 15, 'alto'],
    [4, 5, 20, 'alto'],
]);

it('no permite borrar a un miembro del equipo usado en la RACI', function (): void {
    $ana = ($this->add)(PlanSection::Equipo, ['name' => 'Ana', 'role' => 'Dev']);
    $luis = ($this->add)(PlanSection::Equipo, ['name' => 'Luis', 'role' => 'Líder']);
    ($this->add)(PlanSection::Raci, ['activity' => 'Diseño', 'responsible' => $ana['id'], 'accountable' => $luis['id'], 'consulted' => [], 'informed' => []]);

    expect(fn () => $this->service->deleteItem($this->manager, $this->project, PlanSection::Equipo, $ana['id']))
        ->toThrow(DomainException::class, 'figura en la matriz RACI');
});

it('completa el entregable de RACI, riesgos y comunicaciones solo con las tres listas', function (): void {
    $ana = ($this->add)(PlanSection::Equipo, ['name' => 'Ana', 'role' => 'Dev']);
    ($this->add)(PlanSection::Raci, ['activity' => 'Diseño', 'responsible' => $ana['id'], 'accountable' => $ana['id']]);
    ($this->add)(PlanSection::Riesgos, ['description' => 'R', 'probability' => '2', 'impact' => '2', 'response' => 'X', 'owner' => 'Ana']);
    expect(planDeliverableDone($this->project, 'pla-raci-riesgos-comunicaciones'))->toBeFalse();

    ($this->add)(PlanSection::Comunicaciones, ['audience' => 'Sponsor', 'information' => 'Avance', 'frequency' => 'mensual', 'channel' => 'Correo', 'owner' => 'Ana']);
    ($this->add)(PlanSection::Calidad, ['deliverable' => 'Portal', 'criterion' => 'Sin críticos', 'acceptance_criteria' => 'Visto bueno']);

    expect(planDeliverableDone($this->project, 'pla-raci-riesgos-comunicaciones'))->toBeTrue()
        ->and(planDeliverableDone($this->project, 'pla-criterios-calidad'))->toBeTrue();
});

it('rechaza editar un elemento inexistente', function (): void {
    ($this->add)(PlanSection::Equipo, ['name' => 'Ana', 'role' => 'Dev']);

    expect(fn () => $this->service->updateItem($this->manager, $this->project, PlanSection::Equipo, 'no-existe', ['name' => 'X', 'role' => 'Y']))
        ->toThrow(DomainException::class, 'ya no existe');
});

it('rechaza escrituras fuera de Planificación, con proyecto archivado o con paso pendiente', function (Closure $arrange, string $message): void {
    $project = $arrange($this->project);

    expect(fn () => $this->service->addItem($this->manager, $project, PlanSection::Equipo, ['name' => 'X', 'role' => 'Y']))
        ->toThrow(DomainException::class, $message);
})->with([
    'fuera de Planificación' => [fn (Project $p) => tap($p)->update(['current_phase' => ProjectPhase::Ejecucion->value]), 'fase de Planificación'],
    'archivado' => [fn (Project $p) => tap($p)->update(['status' => 'archivado']), 'archivado'],
    'paso pendiente' => [function (Project $p): Project {
        PhaseTransition::query()->create([
            'project_id' => (string) $p->getKey(),
            'transition_type' => PhaseTransitionType::Avance->value,
            'from_phase' => ProjectPhase::Planificacion->value,
            'to_phase' => ProjectPhase::Ejecucion->value,
            'status' => PhaseTransitionStatus::Pendiente->value,
            'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c', 'requested_at' => now('UTC'),
        ]);

        return $p;
    }, 'solicitud de paso de fase pendiente'],
]);

it('reintenta ante una escritura concurrente sin perder elementos', function (): void {
    ($this->add)(PlanSection::Equipo, ['name' => 'Ana', 'role' => 'Dev']);
    $stale = $this->service->find($this->project);
    ($this->add)(PlanSection::Equipo, ['name' => 'Luis', 'role' => 'Líder']);

    // Una escritura basada en una versión vieja falla; el servicio relee y conserva ambos miembros
    $affected = ProjectPlan::query()->where('_id', $stale->getKey())->where('version', $stale->version)->update(['team' => []]);
    ($this->add)(PlanSection::Equipo, ['name' => 'Eva', 'role' => 'QA']);

    expect($affected)->toBe(0)
        ->and(array_column($this->service->find($this->project)->items(PlanSection::Equipo), 'name'))->toBe(['Ana', 'Luis', 'Eva']);
});
