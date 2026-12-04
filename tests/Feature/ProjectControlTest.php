<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PerformanceMeasurement;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'predictivo',
            'scope' => [],
            'schedule' => [['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false]],
            'cost' => ['items' => [], 'total' => 10000.0],
        ]]]],
    ]);
    $this->id = (string) $this->project->getKey();
    $this->url = '/proyectos/'.$this->id.'/seguimiento';
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'progress' => 40]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'date' => '2026-11-04', 'cost' => 4500.0]);
});

it('muestra el valor ganado a la fecha de corte con semáforos explicados en texto', function (): void {
    $this->actingAs($this->manager)->get($this->url.'?corte=2026-11-05')
        ->assertOk()
        ->assertSee('Seguimiento y control')
        ->assertSee('Valor planificado (PV)')
        ->assertSee('$ 5,000.00')
        ->assertSee('$ 4,000.00')
        ->assertSee('$ 4,500.00')
        ->assertSee('-$ 500.00')
        ->assertSee('$ 11,250.00')
        ->assertSee('CPI 0.89: ámbar')
        ->assertSee('SPI 0.80: rojo')
        ->assertSee('Registrar medición');
});

it('cambia los valores al cambiar la fecha de corte', function (): void {
    $this->actingAs($this->manager)->get($this->url.'?corte=2026-11-10')
        ->assertOk()
        ->assertSee('$ 10,000.00')
        ->assertDontSee('$ 5,000.00');
});

it('muestra «No calculable» cuando un índice no se puede dividir', function (): void {
    WorkEntry::query()->delete();

    $this->actingAs($this->manager)->get($this->url.'?corte=2026-11-05')
        ->assertOk()
        ->assertSee('No calculable')
        ->assertSee('CPI no calculable');
});

it('avisa de una fecha de corte inválida o futura y usa hoy', function (): void {
    $this->actingAs($this->manager)->get($this->url.'?corte=2999-01-01')
        ->assertOk()
        ->assertSee('La fecha de corte no puede ser futura');
    $this->actingAs($this->manager)->get($this->url.'?corte=no-es-fecha')
        ->assertOk()
        ->assertSee('La fecha de corte no es válida');
});

it('avisa si el proyecto no tiene línea base', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->manager)->get('/proyectos/'.$project->getKey().'/seguimiento')
        ->assertOk()
        ->assertSee('no tiene línea base')
        ->assertDontSee('Registrar medición');
});

it('guarda una medición y la lista en el historial', function (): void {
    $this->actingAs($this->manager)->post($this->url.'/mediciones', ['cutoff_date' => '2026-11-05'])
        ->assertRedirect($this->url.'?corte=2026-11-05');

    expect(PerformanceMeasurement::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'performance_measurement.recorded')->count())->toBe(1);

    $this->actingAs($this->manager)->get($this->url.'?corte=2026-11-05')
        ->assertSee('Mediciones guardadas')
        ->assertSee('2026-11-05');
});

it('valida la fecha de la medición', function (): void {
    $this->actingAs($this->manager)->post($this->url.'/mediciones', [])->assertSessionHasErrors('cutoff_date');
    $this->actingAs($this->manager)->post($this->url.'/mediciones', ['cutoff_date' => '2999-01-01'])->assertSessionHasErrors('cutoff_date');
    $this->actingAs($this->manager)->post($this->url.'/mediciones', ['cutoff_date' => 'ayer'])->assertSessionHasErrors('cutoff_date');
});

it('niega el acceso a otro gerente y deja al Superadmin en solo lectura', function (): void {
    $other = User::factory()->administrador()->create();
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($other)->get($this->url)->assertForbidden();
    $this->actingAs($other)->post($this->url.'/mediciones', ['cutoff_date' => '2026-11-05'])->assertForbidden();
    $this->actingAs($superadmin)->get($this->url.'?corte=2026-11-05')->assertOk()->assertSee('solo lectura')->assertDontSee('Registrar medición');
    $this->actingAs($superadmin)->post($this->url.'/mediciones', ['cutoff_date' => '2026-11-05'])->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_control')->count())->toBe(3);
});

it('deja el seguimiento en solo lectura fuera de su fase', function (): void {
    $project = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create(['manager_id' => (string) $this->manager->getKey()]);

    $this->actingAs($this->manager)->get('/proyectos/'.$project->getKey().'/seguimiento')->assertOk()->assertSee('solo lectura');
    $this->actingAs($this->manager)->post('/proyectos/'.$project->getKey().'/seguimiento/mediciones', ['cutoff_date' => '2026-11-05'])->assertForbidden();
});

it('muestra el aviso y rechaza la medición con una solicitud de paso pendiente', function (): void {
    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    $this->actingAs($this->manager)->get($this->url.'?corte=2026-11-05')->assertOk()->assertSee('solicitud de paso de fase pendiente')->assertDontSee('Registrar medición');
    $this->actingAs($this->manager)->from($this->url)->post($this->url.'/mediciones', ['cutoff_date' => '2026-11-05'])->assertRedirect($this->url)->assertSessionHasErrors('control');
});

it('enlaza el seguimiento desde el menú del proyecto y desde el entregable gestionado', function (): void {
    $this->actingAs($this->manager)->get('/proyectos/'.$this->id)
        ->assertOk()
        ->assertSee($this->url, false)
        ->assertSee('Ir al seguimiento y control');
});
