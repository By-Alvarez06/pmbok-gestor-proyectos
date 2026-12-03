<?php

declare(strict_types=1);

use App\Enums\PlanSection;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectPlan;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey(), 'planned_budget' => 1000.0]);
    $this->base = '/proyectos/'.$this->project->getKey().'/planificacion';
});

it('muestra el resumen del plan al gerente con enfoque, secciones y cumplimiento', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Plan del proyecto')
        ->assertSee('Guardar enfoque')
        ->assertSee('Matriz RACI')
        ->assertSee('Registro de riesgos')
        ->assertSee('Pendiente');
});

it('guarda el enfoque y valida la justificación', function (): void {
    $this->actingAs($this->manager)->put($this->base.'/enfoque', ['approach' => 'agil'])
        ->assertSessionHasErrors('approach_rationale');
    $this->actingAs($this->manager)->put($this->base.'/enfoque', ['approach' => 'otro', 'approach_rationale' => 'Motivo válido'])
        ->assertSessionHasErrors('approach');

    $this->actingAs($this->manager)->put($this->base.'/enfoque', ['approach' => 'agil', 'approach_rationale' => 'Requisitos cambiantes'])
        ->assertRedirect($this->base);

    $this->actingAs($this->manager)->get($this->base)->assertSee('Requisitos cambiantes');
});

it('añade, edita y elimina elementos de una sección vía HTTP', function (): void {
    $url = $this->base.'/equipo';
    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('Aún no hay registros en esta sección');
    $this->actingAs($this->manager)->post($url, ['name' => 'Ana Ruiz', 'role' => 'Desarrolladora'])->assertRedirect($url);

    $member = ProjectPlan::query()->firstOrFail()->items(PlanSection::Equipo)[0];
    $this->actingAs($this->manager)->get($url.'?editar='.$member['id'])->assertSee('Editar miembro del equipo')->assertSee('Ana Ruiz');
    $this->actingAs($this->manager)->put($url.'/'.$member['id'], ['name' => 'Ana R.', 'role' => 'Líder'])->assertRedirect($url);
    $this->actingAs($this->manager)->get($url)->assertSee('Ana R.')->assertSee('data-confirm-dialog="confirm-plan-dialog"', false);

    $this->actingAs($this->manager)->delete($url.'/'.$member['id'])->assertRedirect($url);
    expect(ProjectPlan::query()->firstOrFail()->items(PlanSection::Equipo))->toBe([])
        ->and(AuditLog::query()->where('action', 'like', 'project_plan.item_%')->count())->toBe(3);
});

it('exige el código EDT con enfoque predictivo y la prioridad con enfoque ágil', function (): void {
    $this->actingAs($this->manager)->put($this->base.'/enfoque', ['approach' => 'predictivo', 'approach_rationale' => 'Alcance estable']);
    $this->actingAs($this->manager)->post($this->base.'/alcance', ['name' => 'Portal'])->assertSessionHasErrors('code');

    $this->actingAs($this->manager)->put($this->base.'/enfoque', ['approach' => 'agil', 'approach_rationale' => 'Alcance incierto']);
    $this->actingAs($this->manager)->post($this->base.'/alcance', ['name' => 'Historia'])->assertSessionHasErrors('priority');
    $this->actingAs($this->manager)->post($this->base.'/alcance', ['name' => 'Historia', 'priority' => 'alta'])->assertSessionHasNoErrors();
});

it('valida fechas, hito y dependencias del cronograma y dibuja el Gantt con su tabla', function (): void {
    $url = $this->base.'/cronograma';
    $this->actingAs($this->manager)->post($url, ['name' => 'X', 'start_date' => '2027-02-01', 'end_date' => '2027-01-01'])->assertSessionHasErrors('end_date');
    $this->actingAs($this->manager)->post($url, ['name' => 'Sin fin', 'start_date' => '2027-02-01'])->assertSessionHasErrors('end_date');

    $this->actingAs($this->manager)->post($url, ['name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05'])->assertRedirect($url);
    $design = ProjectPlan::query()->firstOrFail()->items(PlanSection::Cronograma)[0];
    $this->actingAs($this->manager)->post($url, ['name' => 'Entrega', 'start_date' => '2027-02-05', 'is_milestone' => '1', 'depends_on' => [$design['id']]])->assertRedirect($url);
    $this->actingAs($this->manager)->post($url, ['name' => 'Mala', 'start_date' => '2027-02-05', 'end_date' => '2027-02-06', 'depends_on' => ['no-existe']])->assertSessionHasErrors('depends_on.0');

    $this->actingAs($this->manager)->get($url)
        ->assertOk()
        ->assertSee('Diagrama de Gantt')
        ->assertSee('(Hito)')
        ->assertSee('<caption', false)
        ->assertSee('Diseño');
});

it('rechaza una dependencia circular al editar', function (): void {
    $url = $this->base.'/cronograma';
    $this->actingAs($this->manager)->post($url, ['name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-02']);
    $a = ProjectPlan::query()->firstOrFail()->items(PlanSection::Cronograma)[0];
    $this->actingAs($this->manager)->post($url, ['name' => 'B', 'start_date' => '2027-01-03', 'end_date' => '2027-01-04', 'depends_on' => [$a['id']]]);
    $b = ProjectPlan::query()->firstOrFail()->items(PlanSection::Cronograma)[1];

    $this->actingAs($this->manager)->put($url.'/'.$a['id'], ['name' => 'A', 'start_date' => '2027-01-01', 'end_date' => '2027-01-02', 'depends_on' => [$b['id']]])
        ->assertSessionHasErrors('depends_on');
});

it('muestra el total del presupuesto y avisa si supera el presupuesto del proyecto', function (): void {
    $url = $this->base.'/presupuesto';
    $this->actingAs($this->manager)->post($url, ['name' => 'Desarrollo', 'category' => 'personal', 'amount' => '1500.50'])->assertRedirect($url);
    $this->actingAs($this->manager)->post($url, ['name' => 'Mala', 'category' => 'inexistente', 'amount' => '-1'])->assertSessionHasErrors(['category', 'amount']);

    $this->actingAs($this->manager)->get($url)
        ->assertSee('$ 1,500.50')
        ->assertSee('supera el presupuesto preliminar');
});

it('gestiona la RACI solo con equipo, muestra la severidad de los riesgos y bloquea borrar a un miembro usado', function (): void {
    $raci = $this->base.'/raci';
    $this->actingAs($this->manager)->get($raci)->assertSee('Primero registra a los miembros del equipo');

    $this->actingAs($this->manager)->post($this->base.'/equipo', ['name' => 'Ana', 'role' => 'Dev']);
    $this->actingAs($this->manager)->post($this->base.'/equipo', ['name' => 'Luis', 'role' => 'Líder']);
    [$ana, $luis] = ProjectPlan::query()->firstOrFail()->items(PlanSection::Equipo);

    $this->actingAs($this->manager)->post($raci, ['activity' => 'Diseño', 'responsible' => $ana['id'], 'accountable' => 'fuera'])->assertSessionHasErrors('accountable');
    $this->actingAs($this->manager)->post($raci, ['activity' => 'Diseño', 'responsible' => $ana['id'], 'accountable' => $luis['id'], 'consulted' => [$luis['id']]])->assertRedirect($raci);

    $this->actingAs($this->manager)->from($this->base.'/equipo')->delete($this->base.'/equipo/'.$ana['id'])->assertSessionHasErrors('plan');

    $this->actingAs($this->manager)->post($this->base.'/riesgos', ['description' => 'Retraso', 'probability' => '4', 'impact' => '5', 'response' => 'Alterno', 'owner' => 'Luis'])->assertRedirect();
    $this->actingAs($this->manager)->get($this->base.'/riesgos')->assertSee('20 · Alto');
    $this->actingAs($this->manager)->get($this->base)->assertSee('Alto: 1');
});

it('devuelve 404 para una sección inexistente', function (): void {
    $this->actingAs($this->manager)->get($this->base.'/inventada')->assertNotFound();
});

it('niega el acceso a otro gerente con auditoría y deja al Superadmin en solo lectura', function (): void {
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base.'/equipo', ['name' => 'X', 'role' => 'Y'])->assertForbidden();
    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_plan')->count())->toBe(2);

    $this->actingAs($superadmin)->get($this->base.'/equipo')->assertOk()->assertSee('solo lectura')->assertDontSee('Añadir miembro');
    $this->actingAs($superadmin)->post($this->base.'/equipo', ['name' => 'X', 'role' => 'Y'])->assertForbidden();
});

it('deja el plan en solo lectura fuera de Planificación', function (): void {
    ProjectPlan::factory()->complete()->create(['project_id' => (string) $this->project->getKey()]);
    $this->project->update(['current_phase' => ProjectPhase::Ejecucion->value]);

    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('Las líneas base están congeladas')->assertDontSee('Guardar enfoque');
    $this->actingAs($this->manager)->post($this->base.'/equipo', ['name' => 'X', 'role' => 'Y'])->assertForbidden();
    $this->actingAs($this->manager)->delete($this->base.'/equipo/tm1')->assertForbidden();
});

it('enlaza la planificación desde la ficha del proyecto', function (): void {
    $this->actingAs($this->manager)->get('/proyectos/'.$this->project->getKey())->assertSee($this->base, false);
});
