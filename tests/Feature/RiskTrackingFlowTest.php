<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Enums\RiskTrackingStatus;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\RiskTracking;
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
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['plan' => ['risks' => [
            ['id' => 'ri1', 'description' => 'Retraso del proveedor', 'probability' => 4, 'impact' => 5, 'severity' => 20, 'response' => 'Contratar alterno', 'owner' => 'Luis Paz'],
        ]]]]],
    ]);
    $this->id = (string) $this->project->getKey();
    $this->base = '/proyectos/'.$this->id.'/seguimiento/riesgos';
    $this->valid = ['description' => 'Cambio regulatorio', 'probability' => 3, 'impact' => 4, 'response' => 'Asesoría', 'owner' => 'Ana', 'trigger' => 'Nueva norma'];
});

it('materializa los riesgos del plan al abrir la página como gerente y los muestra con su nivel', function (): void {
    $this->actingAs($this->manager)->get($this->base)
        ->assertOk()
        ->assertSee('Seguimiento de riesgos')
        ->assertSee('Retraso del proveedor')
        ->assertSee('Alto (20)')
        ->assertSee('Identificado')
        ->assertSee('Nuevo riesgo');

    expect(RiskTracking::query()->count())->toBe(1);
});

it('el Superadmin consulta en solo lectura sin materializar nada', function (): void {
    $this->actingAs($this->superadmin)->get($this->base)->assertOk()->assertSee('solo lectura')->assertDontSee('Nuevo riesgo');

    expect(RiskTracking::query()->count())->toBe(0);
});

it('valida en línea y registra un riesgo nuevo', function (): void {
    $this->actingAs($this->manager)->post($this->base, [])->assertSessionHasErrors(['description', 'probability', 'impact']);
    $this->actingAs($this->manager)->post($this->base, [...$this->valid, 'probability' => 9])->assertSessionHasErrors('probability');

    $this->actingAs($this->manager)->post($this->base, $this->valid)->assertRedirect($this->base);
    $this->actingAs($this->manager)->get($this->base)->assertSee('Cambio regulatorio')->assertSee('Medio (12)')->assertSee('Eliminar riesgo');
});

it('cambia el estado con vínculos y deja el historial visible', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $risk = RiskTracking::query()->firstOrFail();
    $incident = Incident::factory()->create(['project_id' => $this->id, 'title' => 'Proveedor caído']);
    $change = ChangeRequest::factory()->create(['project_id' => $this->id, 'title' => 'Nuevo proveedor']);

    $this->actingAs($this->manager)->patch($this->base.'/'.$risk->getKey().'/estado', ['status' => 'raro'])->assertSessionHasErrors('status');
    $this->actingAs($this->manager)->patch($this->base.'/'.$risk->getKey().'/estado', [
        'status' => 'materializado', 'note' => 'Se cayó el proveedor.', 'incident_id' => (string) $incident->getKey(), 'change_request_id' => (string) $change->getKey(),
    ])->assertRedirect($this->base);

    expect($risk->refresh()->status)->toBe(RiskTrackingStatus::Materializado);
    $this->actingAs($this->manager)->get($this->base)
        ->assertSee('Proveedor caído')
        ->assertSee('Nuevo proveedor')
        ->assertSee('Se cayó el proveedor.')
        ->assertSee('Historial de estados');
});

it('muestra el error del servicio si el vínculo es de otro proyecto', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $risk = RiskTracking::query()->firstOrFail();
    $foreign = Incident::factory()->create();

    $this->actingAs($this->manager)->from($this->base)->patch($this->base.'/'.$risk->getKey().'/estado', ['status' => 'vigilado', 'incident_id' => (string) $foreign->getKey()])
        ->assertRedirect($this->base)
        ->assertSessionHasErrors('control');
});

it('elimina solo riesgos nuevos', function (): void {
    $this->actingAs($this->manager)->get($this->base);
    $this->actingAs($this->manager)->post($this->base, $this->valid);
    $plan = RiskTracking::query()->where('source', 'plan')->firstOrFail();
    $new = RiskTracking::query()->where('source', 'nuevo')->firstOrFail();

    $this->actingAs($this->manager)->get($this->base)->assertSee('data-confirm-dialog="confirm-risk-dialog"', false);
    $this->actingAs($this->manager)->from($this->base)->delete($this->base.'/'.$plan->getKey())->assertSessionHasErrors('control');
    $this->actingAs($this->manager)->delete($this->base.'/'.$new->getKey())->assertRedirect($this->base);

    expect(RiskTracking::query()->count())->toBe(1);
});

it('niega la escritura a otros usuarios, audita el 403 y aísla riesgos de otros proyectos', function (): void {
    $other = User::factory()->administrador()->create();
    $foreign = RiskTracking::factory()->create();

    $this->actingAs($other)->get($this->base)->assertForbidden();
    $this->actingAs($this->superadmin)->post($this->base, $this->valid)->assertForbidden();
    $this->actingAs($this->manager)->patch($this->base.'/'.$foreign->getKey().'/estado', ['status' => 'vigilado'])->assertNotFound();
    $this->actingAs($this->manager)->delete($this->base.'/'.$foreign->getKey())->assertNotFound();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'project_control')->count())->toBe(2);
});
