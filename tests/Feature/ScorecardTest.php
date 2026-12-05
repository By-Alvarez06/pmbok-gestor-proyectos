<?php

declare(strict_types=1);

use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\CmiIndicatorSetting;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMovement;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkEntry;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

function xlsxContents(string $binary): string
{
    $path = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($path, $binary);
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if (str_starts_with($name, 'xl/worksheets/') || $name === 'xl/workbook.xml') {
            $xml .= (string) $zip->getFromName($name);
        }
    }
    $zip->close();
    unlink($path);

    return $xml;
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->manager = User::factory()->administrador()->create(['name' => 'Gerente Uno']);
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'name' => 'Proyecto Uno',
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'predictivo', 'scope' => [],
            'schedule' => [['id' => 'a1', 'name' => 'Desarrollo', 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'is_milestone' => false]],
            'cost' => ['items' => [], 'total' => 10000.0],
        ]]]],
    ]);
    $this->id = (string) $this->project->getKey();
    $this->url = '/proyectos/'.$this->id.'/cmi';
    ProjectTask::factory()->create(['project_id' => $this->id, 'start_date' => '2026-11-01', 'end_date' => '2026-11-10', 'progress' => 40]);
    WorkEntry::factory()->create(['project_id' => $this->id, 'date' => '2026-11-04', 'cost' => 4500.0]);
});

it('muestra las cuatro perspectivas con sus indicadores, metas y estados en texto', function (): void {
    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('Perspectiva Financiera')
        ->assertSee('Perspectiva Cliente e interesados')
        ->assertSee('Perspectiva Procesos internos')
        ->assertSee('Perspectiva Aprendizaje y crecimiento')
        ->assertSee('Índice de desempeño de costo (CPI)')
        ->assertSee('Satisfacción del sponsor')
        ->assertSee('Riesgos altos abiertos')
        ->assertSee('Rotación del equipo')
        ->assertSee('Exportar a PDF')
        ->assertSee('Sin datos')
        ->assertSee('Aún no hay historial suficiente')
        ->assertSee('<caption', false);
});

it('bloquea el CMI de otro gerente y audita el intento', function (): void {
    $other = User::factory()->administrador()->create();

    $this->actingAs($other)->get($this->url)->assertForbidden();
    $this->actingAs($other)->get($this->url.'/exportar/pdf')->assertForbidden();

    expect(AuditLog::query()->where('action', 'access.denied')->where('entity_type', 'cmi')->count())->toBe(2);
});

it('muestra el historial con tabla accesible y gráfico cuando hay mediciones', function (): void {
    PerformanceMeasurement::factory()->create(['project_id' => $this->id, 'cutoff_date' => '2026-11-01', 'cpi' => 0.8]);
    PerformanceMeasurement::factory()->create(['project_id' => $this->id, 'cutoff_date' => '2026-11-04', 'cpi' => 0.93]);

    $this->actingAs($this->manager)->get($this->url)
        ->assertOk()
        ->assertSee('Mejora')
        ->assertSee('<polyline', false)
        ->assertSee('Valores históricos de cada indicador con su fecha');
});

it('permite al Superadmin cambiar un umbral y se refleja de inmediato con auditoría', function (): void {
    $before = $this->actingAs($this->manager)->get($this->url)->getContent();
    expect($before)->toContain('Ámbar');

    $this->actingAs($this->superadmin)->get('/admin/cmi/indicadores')->assertOk()->assertSee('Metas y umbrales del CMI');
    $this->actingAs($this->superadmin)->put('/admin/cmi/indicadores/cpi', ['target' => 1.2, 'warning' => 1.1, 'critical' => 1.0])
        ->assertRedirect('/admin/cmi/indicadores');

    $this->actingAs($this->manager)->get($this->url)->assertOk()->assertSee('Verde desde 1,10');

    $log = AuditLog::query()->where('action', 'scorecard.threshold_updated')->first();
    expect($log->entity_id)->toBe('cpi')->and($log->old_values['warning'])->toBe(0.95)->and($log->new_values['warning'])->toBe(1.1);

    $this->actingAs($this->superadmin)->delete('/admin/cmi/indicadores/cpi')->assertRedirect('/admin/cmi/indicadores');
    expect(CmiIndicatorSetting::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'scorecard.threshold_reset')->count())->toBe(1);
});

it('rechaza umbrales incoherentes o vacíos y bloquea a los Administradores', function (): void {
    $this->actingAs($this->superadmin)->from('/admin/cmi/indicadores')
        ->put('/admin/cmi/indicadores/cpi', ['target' => 1.0, 'warning' => 0.8, 'critical' => 0.9])
        ->assertSessionHasErrors('critical');
    $this->actingAs($this->superadmin)->from('/admin/cmi/indicadores')
        ->put('/admin/cmi/indicadores/cpi', ['target' => '', 'warning' => 'x'])
        ->assertSessionHasErrors(['target', 'warning', 'critical']);
    $this->actingAs($this->superadmin)->from('/admin/cmi/indicadores')
        ->put('/admin/cmi/indicadores/no-existe', ['target' => 1, 'warning' => 1, 'critical' => 1])
        ->assertSessionHasErrors('scorecard');
    $this->actingAs($this->superadmin)->from('/admin/cmi/indicadores')->delete('/admin/cmi/indicadores/no-existe')->assertSessionHasErrors('scorecard');

    $this->actingAs($this->manager)->get('/admin/cmi/indicadores')->assertForbidden();
    $this->actingAs($this->manager)->put('/admin/cmi/indicadores/cpi', ['target' => 1, 'warning' => 1, 'critical' => 1])->assertForbidden();
    $this->actingAs($this->manager)->delete('/admin/cmi/indicadores/cpi')->assertForbidden();
});

it('muestra el ranking de peor a mejor y el presupuesto total frente al ejecutado', function (): void {
    $healthy = Project::factory()->inPhase(ProjectPhase::Planificacion)->create(['manager_id' => (string) $this->manager->getKey(), 'name' => 'Proyecto Sano']);
    Project::factory()->archived()->create(['name' => 'Proyecto Archivado']);

    $page = $this->actingAs($this->superadmin)->get('/cmi')
        ->assertOk()
        ->assertSee('Ranking de salud del portafolio')
        ->assertSee('Presupuesto total frente al ejecutado')
        ->assertSee('10.000,00')
        ->assertSee('4.500,00')
        ->assertSee('45,0 %')
        ->assertSee('Sin presupuesto base');

    $content = $page->getContent();
    expect(strpos($content, 'Proyecto Uno'))->toBeLessThan(strrpos($content, (string) $healthy->name));
    $this->actingAs($this->manager)->get('/cmi')->assertForbidden();
});

it('muestra estados vacíos en el ranking y el presupuesto sin presupuesto base', function (): void {
    Project::query()->delete();
    $solo = Project::factory()->create();

    $this->actingAs($this->superadmin)->get('/cmi')
        ->assertOk()
        ->assertSee('Ningún proyecto tiene aún presupuesto base')
        ->assertSee((string) $solo->code);
});

it('exporta el CMI del proyecto a PDF y Excel con los mismos datos y lo audita', function (): void {
    $pdf = $this->actingAs($this->manager)->get($this->url.'/exportar/pdf');
    $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(str_starts_with($pdf->getContent(), '%PDF'))->toBeTrue();

    $excel = $this->actingAs($this->manager)->get($this->url.'/exportar/excel');
    $excel->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $strings = xlsxContents($excel->getContent());

    expect($strings)->toContain('Índice de desempeño de costo (CPI)')->toContain('Rojo')->toContain('Ámbar')
        ->toContain('<v>0.8889</v>')->toContain('Financiera');
    expect(AuditLog::query()->where('action', 'scorecard.exported')->count())->toBe(2);
});

it('exporta el CMI del portafolio a PDF y Excel solo para el Superadmin', function (): void {
    $this->actingAs($this->superadmin)->get('/cmi/exportar/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');

    $excel = $this->actingAs($this->superadmin)->get('/cmi/exportar/excel');
    $excel->assertOk();
    $strings = xlsxContents($excel->getContent());

    expect($strings)->toContain('Ranking de salud')->toContain('Proyecto Uno')->toContain('Presupuesto');
    $this->actingAs($this->manager)->get('/cmi/exportar/pdf')->assertForbidden();
    $this->actingAs($this->manager)->get('/cmi/exportar/excel')->assertForbidden();
});

it('permite al gerente registrar satisfacción, capacitación y movimientos y los refleja en el CMI', function (): void {
    $this->actingAs($this->manager)->post($this->url.'/satisfaccion', ['score' => 4, 'date' => '2026-11-03', 'comment' => 'Bien'])->assertRedirect($this->url);
    $this->actingAs($this->manager)->post($this->url.'/capacitacion', ['hours' => 8, 'date' => '2026-11-03', 'description' => 'Curso Laravel'])->assertRedirect($this->url);
    $this->actingAs($this->manager)->post($this->url.'/equipo', ['type' => 'baja', 'person' => 'Ana', 'date' => '2026-11-03'])->assertRedirect($this->url);

    expect(SponsorSatisfaction::query()->count())->toBe(1)->and(TrainingSession::query()->count())->toBe(1)->and(TeamMovement::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('entity_type', 'scorecard')->count())->toBe(3);

    $this->actingAs($this->manager)->get($this->url)->assertOk()->assertSee('4,0 / 5')->assertSee('8,0 h')->assertSee('Curso Laravel')->assertSee('Baja · Ana');

    $record = TrainingSession::query()->first();
    $this->actingAs($this->manager)->delete($this->url.'/capacitacion/'.$record->getKey())->assertRedirect($this->url);
    expect(TrainingSession::query()->count())->toBe(0);
});

it('valida los registros y rechaza a quien no es el gerente asignado o si está archivado', function (): void {
    $this->actingAs($this->manager)->from($this->url)->post($this->url.'/satisfaccion', ['score' => 9, 'date' => '2999-01-01'])->assertSessionHasErrors(['score', 'date']);
    $this->actingAs($this->manager)->from($this->url)->post($this->url.'/capacitacion', ['hours' => 0, 'date' => '2026-11-03', 'description' => ''])->assertSessionHasErrors(['hours', 'description']);
    $this->actingAs($this->manager)->from($this->url)->post($this->url.'/equipo', ['type' => 'otro', 'person' => '', 'date' => 'x'])->assertSessionHasErrors(['type', 'person', 'date']);

    $this->actingAs($this->superadmin)->post($this->url.'/satisfaccion', ['score' => 4, 'date' => '2026-11-03'])->assertForbidden();
    $this->actingAs($this->superadmin)->delete($this->url.'/capacitacion/abc')->assertForbidden();

    $archived = Project::factory()->archived()->create(['manager_id' => (string) $this->manager->getKey()]);
    $this->actingAs($this->manager)->post('/proyectos/'.$archived->getKey().'/cmi/satisfaccion', ['score' => 4, 'date' => '2026-11-03'])->assertForbidden();
    expect(SponsorSatisfaction::query()->count())->toBe(0);
});

it('informa si el registro a eliminar no existe', function (): void {
    $this->actingAs($this->manager)->from($this->url)->delete($this->url.'/equipo/inexistente')->assertSessionHasErrors('scorecard');
});
