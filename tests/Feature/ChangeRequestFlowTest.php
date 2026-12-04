<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'hibrido',
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'description' => '', 'priority' => 'alta']],
            'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false, 'depends_on' => []]],
            'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo', 'category' => 'personal', 'amount' => 12000.0]], 'total' => 12000.0],
        ]]]],
    ]);
    $this->id = (string) $this->project->getKey();
    $this->base = '/proyectos/'.$this->id.'/seguimiento/cambios';
    $this->valid = [
        'type' => 'costo',
        'title' => 'Ajuste del desarrollo',
        'description' => 'Más horas de integración.',
        'justification' => 'El alcance creció.',
        'impact_scope' => 'Sin impacto.',
        'impact_schedule' => 'Sin impacto.',
        'impact_cost' => 'Aumenta 3 000.',
    ];
});

/** Crea una solicitud de costo lista para decidir y devuelve su URL. */
function pendingChange(object $test): ChangeRequest
{
    $test->actingAs($test->manager)->post($test->base, $test->valid);
    $change = ChangeRequest::query()->firstOrFail();
    $url = $test->base.'/'.$change->getKey();
    $test->actingAs($test->manager)->post($url.'/items', ['op' => 'update', 'item_id' => 'bu1', 'amount' => '15000']);
    $test->actingAs($test->manager)->patch($url.'/enviar');

    return $change->refresh();
}

it('muestra el estado vacío y el formulario de nueva solicitud al gerente', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Solicitudes de cambio')
        ->assertSee('Aún no hay solicitudes')
        ->assertSee('Nueva solicitud');
});

it('valida en línea la nueva solicitud y la crea en borrador', function (): void {
    $this->actingAs($this->manager)->post($this->base, [])->assertSessionHasErrors(['type', 'title', 'description', 'justification']);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'type' => 'otro'])->assertSessionHasErrors('type');

    $this->actingAs($this->manager)->post($this->base, $this->valid)->assertRedirect();
    $change = ChangeRequest::query()->firstOrFail();

    expect($change->status)->toBe(ChangeRequestStatus::Borrador);
    $this->actingAs($this->manager)->get($this->base.'/'.$change->getKey())
        ->assertOk()
        ->assertSee('Ajuste del desarrollo')
        ->assertSee('Borrador')
        ->assertSee('Agregar cambio');
    $this->actingAs($this->manager)->get($this->base)->assertSee('Ajuste del desarrollo');
});

it('agrega y quita cambios propuestos y los muestra en una tabla', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $change = ChangeRequest::query()->firstOrFail();
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->manager)->post($url.'/items', ['op' => 'update', 'item_id' => 'bu1', 'amount' => '15000'])->assertRedirect($url);
    $this->actingAs($this->manager)->post($url.'/items', ['op' => 'borrar'])->assertSessionHasErrors('op');
    $this->actingAs($this->manager)->get($url)->assertSee('Desarrollo')->assertSee('15000');

    $this->actingAs($this->manager)->from($url)->post($url.'/items', ['op' => 'update', 'item_id' => 'bu1', 'amount' => '-3'])->assertSessionHasErrors('amount');
    $this->actingAs($this->manager)->delete($url.'/items/0')->assertRedirect($url);
    expect($change->refresh()->changes)->toBe([]);
});

it('edita y elimina una solicitud en borrador', function (): void {
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $change = ChangeRequest::query()->firstOrFail();
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->manager)->put($url, [...$this->valid, 'title' => 'Título nuevo'])->assertRedirect($url);
    expect($change->refresh()->title)->toBe('Título nuevo');

    $this->actingAs($this->manager)->get($url)->assertSee('data-confirm-dialog="confirm-change-dialog"', false);
    $this->actingAs($this->manager)->delete($url)->assertRedirect($this->base);
    expect(ChangeRequest::query()->count())->toBe(0);
});

it('rechaza enviar sin análisis de impacto o sin cambios y envía la solicitud completa', function (): void {
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'impact_cost' => '']);
    $change = ChangeRequest::query()->firstOrFail();
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->manager)->from($url)->patch($url.'/enviar')->assertRedirect($url)->assertSessionHasErrors('control');

    $this->actingAs($this->manager)->put($url, $this->valid);
    $this->actingAs($this->manager)->from($url)->patch($url.'/enviar')->assertSessionHasErrors('control');

    $this->actingAs($this->manager)->post($url.'/items', ['op' => 'update', 'item_id' => 'bu1', 'amount' => '15000']);
    $this->actingAs($this->manager)->patch($url.'/enviar')->assertRedirect($url);
    expect($change->refresh()->status)->toBe(ChangeRequestStatus::Pendiente);
});

it('solo muestra el formulario de decisión al Superadmin y solo con la solicitud pendiente', function (): void {
    $change = pendingChange($this);
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->manager)->get($url)->assertOk()->assertSee('Pendiente de decisión')->assertDontSee('Registrar decisión');
    $this->actingAs($this->superadmin)->get($url)->assertOk()->assertSee('Registrar decisión')->assertSee('Aprobar')->assertSee('Rechazar');
});

it('aprueba la solicitud, crea la versión 2 y el seguimiento usa el presupuesto nuevo', function (): void {
    $change = pendingChange($this);
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->superadmin)->patch($url.'/decision', ['decision' => 'aprobada', 'note' => 'Aprobado.'])->assertRedirect($url);

    expect($change->refresh()->status)->toBe(ChangeRequestStatus::Aprobada)
        ->and(BaselineVersion::query()->count())->toBe(1);

    $this->actingAs($this->manager)->get($url)->assertSee('Aprobada')->assertSee('Aprobado.')->assertSee('versión 2');
    $this->actingAs($this->manager)->get('/proyectos/'.$this->id.'/seguimiento?corte=2026-11-05')->assertSee('$ 15,000.00')->assertSee('versión 2');

    $baselines = '/proyectos/'.$this->id.'/seguimiento/lineas-base';
    $this->actingAs($this->manager)->get($baselines)->assertOk()->assertSee('Versión 1')->assertSee('Versión 2')->assertSee('Vigente');
    $this->actingAs($this->manager)->get($baselines.'/2')->assertOk()->assertSee('Desarrollo')->assertSee('$ 15,000.00');
    $this->actingAs($this->manager)->get($baselines.'/1')->assertOk()->assertSee('$ 12,000.00');
    $this->actingAs($this->manager)->get($baselines.'/9')->assertNotFound();
});

it('rechaza la solicitud exigiendo motivo', function (): void {
    $change = pendingChange($this);
    $url = $this->base.'/'.$change->getKey();

    $this->actingAs($this->superadmin)->patch($url.'/decision', ['decision' => 'rechazada'])->assertSessionHasErrors('note');
    $this->actingAs($this->superadmin)->patch($url.'/decision', ['decision' => 'otra'])->assertSessionHasErrors('decision');
    $this->actingAs($this->superadmin)->patch($url.'/decision', ['decision' => 'rechazada', 'note' => 'Sin presupuesto.'])->assertRedirect($url);

    expect($change->refresh()->status)->toBe(ChangeRequestStatus::Rechazada)
        ->and(BaselineVersion::query()->count())->toBe(0);
    $this->actingAs($this->manager)->get($url)->assertSee('Rechazada')->assertSee('Sin presupuesto.');
});

it('muestra el error del servicio si la aprobación ya no es aplicable', function (): void {
    $change = pendingChange($this);
    $url = $this->base.'/'.$change->getKey();
    ChangeRequest::query()->where('_id', $change->getKey())->update(['changes' => [['op' => 'update', 'item_id' => 'inexistente', 'fields' => ['amount' => 5.0]]]]);

    $this->actingAs($this->superadmin)->from($url)->patch($url.'/decision', ['decision' => 'aprobada'])
        ->assertRedirect($url)
        ->assertSessionHasErrors('control');
    expect($change->refresh()->status)->toBe(ChangeRequestStatus::Pendiente);
});

it('un elemento de alcance nuevo aparece como entregable de la ejecución', function (): void {
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'type' => 'alcance']);
    $change = ChangeRequest::query()->firstOrFail();
    $url = $this->base.'/'.$change->getKey();
    $this->actingAs($this->manager)->post($url.'/items', ['op' => 'add', 'code' => '1.2', 'name' => 'Panel administrador', 'priority' => 'media']);
    $this->actingAs($this->manager)->patch($url.'/enviar');
    $this->actingAs($this->superadmin)->patch($url.'/decision', ['decision' => 'aprobada']);

    $this->actingAs($this->manager)->get('/proyectos/'.$this->id.'/ejecucion/entregables')->assertOk()->assertSee('Panel administrador');
});

it('niega la decisión al gerente y el acceso a otro gerente, y audita los 403', function (): void {
    $change = pendingChange($this);
    $url = $this->base.'/'.$change->getKey();
    $other = User::factory()->administrador()->create();

    $this->actingAs($this->manager)->patch($url.'/decision', ['decision' => 'aprobada'])->assertForbidden();
    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($other)->post($this->base, $this->valid)->assertForbidden();
    $this->actingAs($this->superadmin)->post($this->base, $this->valid)->assertForbidden();

    expect($change->refresh()->status)->toBe(ChangeRequestStatus::Pendiente)
        ->and(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_control')->count())->toBe(4);
});

it('no opera con solicitudes de otro proyecto', function (): void {
    $foreign = ChangeRequest::factory()->create();

    $this->actingAs($this->manager)->get($this->base.'/'.$foreign->getKey())->assertNotFound();
    $this->actingAs($this->manager)->put($this->base.'/'.$foreign->getKey(), $this->valid)->assertNotFound();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/enviar')->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();
    $this->actingAs($this->superadmin)->patch($this->base.'/'.$foreign->getKey().'/decision', ['decision' => 'aprobada'])->assertNotFound();
});

it('deja las solicitudes en solo lectura con una solicitud de paso pendiente', function (): void {
    $change = pendingChange($this);
    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($this->manager)->get($this->base)->assertOk()->assertSee('solicitud de paso de fase pendiente')->assertDontSee('Nueva solicitud');
    $this->actingAs($this->superadmin)->get($this->base.'/'.$change->getKey())->assertOk()->assertDontSee('Registrar decisión');
    $this->actingAs($this->superadmin)->from($this->base)->patch($this->base.'/'.$change->getKey().'/decision', ['decision' => 'aprobada'])->assertSessionHasErrors('control');
});
