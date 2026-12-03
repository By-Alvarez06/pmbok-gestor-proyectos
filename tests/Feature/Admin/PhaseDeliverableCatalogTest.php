<?php

declare(strict_types=1);

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;
use Tests\Concerns\RefreshesMongoDatabase;

uses(RefreshesMongoDatabase::class);

it('permite al Superadmin listar, filtrar, crear, editar y desactivar entregables vinculados a dominios PMBOK 7', function (): void {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)
        ->get('/admin/entregables')
        ->assertOk()
        ->assertSee('Catálogo de entregables PMBOK 7');

    // Exige al menos un dominio de desempeño PMBOK 7
    $this->actingAs($superadmin)
        ->from('/admin/entregables/crear')
        ->post('/admin/entregables', [
            'code' => 'ini-sin-dominio',
            'phase' => ProjectPhase::Inicio->value,
            'name' => 'Entregable sin dominio',
            'performance_domains' => [],
            'is_required' => '1',
            'sort_order' => 1,
        ])
        ->assertSessionHasErrors('performance_domains');

    // Crear entregable válido
    $this->actingAs($superadmin)
        ->post('/admin/entregables', [
            'code' => 'INI-CASO-NEGOCIO',
            'phase' => ProjectPhase::Inicio->value,
            'name' => 'Caso de negocio aprobado',
            'description' => 'Justificación económica inicial.',
            'performance_domains' => [
                PerformanceDomain::EnfoqueDesarrollo->value,
                PerformanceDomain::Entrega->value,
            ],
            'is_required' => '1',
            'sort_order' => 4,
        ])
        ->assertRedirect('/admin/entregables');

    $template = PhaseDeliverableTemplate::query()->where('code', 'ini-caso-negocio')->first();
    expect($template)->not->toBeNull()
        ->and($template?->is_required)->toBeTrue();

    // Editar plantilla y cambiar a opcional
    $this->actingAs($superadmin)
        ->get('/admin/entregables/'.$template?->getKey().'/editar')
        ->assertOk()
        ->assertSee('Caso de negocio aprobado');

    $this->actingAs($superadmin)
        ->put('/admin/entregables/'.$template?->getKey(), [
            'code' => 'ini-caso-negocio',
            'phase' => ProjectPhase::Inicio->value,
            'name' => 'Caso de negocio refinado',
            'description' => 'Actualizado.',
            'performance_domains' => [PerformanceDomain::Entrega->value],
            'is_required' => '0',
            'sort_order' => 5,
        ])
        ->assertRedirect('/admin/entregables');

    $template?->refresh();
    expect($template?->name)->toBe('Caso de negocio refinado')
        ->and($template?->is_required)->toBeFalse();

    // Filtrar por fase
    $this->actingAs($superadmin)
        ->get('/admin/entregables?phase=inicio')
        ->assertOk()
        ->assertSee('Caso de negocio refinado');

    // Desactivar plantilla
    $this->actingAs($superadmin)
        ->patch('/admin/entregables/'.$template?->getKey().'/estado')
        ->assertRedirect('/admin/entregables');

    expect($template?->fresh()?->is_active)->toBeFalse();
});

it('deniega con 403 y audita intentos de un Administrador sobre el catálogo de entregables', function (): void {
    $manager = User::factory()->administrador()->create();
    $template = PhaseDeliverableTemplate::factory()->create();

    $this->actingAs($manager)->get('/admin/entregables')->assertForbidden();
    $this->actingAs($manager)->get('/admin/entregables/crear')->assertForbidden();
    $this->actingAs($manager)->post('/admin/entregables', [
        'code' => 'int-prohibido',
        'phase' => ProjectPhase::Inicio->value,
        'name' => 'No autorizado',
        'performance_domains' => [PerformanceDomain::Interesados->value],
        'sort_order' => 1,
    ])->assertForbidden();
    $this->actingAs($manager)->get('/admin/entregables/'.$template->getKey().'/editar')->assertForbidden();
    $this->actingAs($manager)->patch('/admin/entregables/'.$template->getKey().'/estado')->assertForbidden();

    $denied = AuditLog::query()
        ->where('action', 'access.denied')
        ->where('entity_type', 'deliverable_template')
        ->where('actor_id', (string) $manager->getKey())
        ->count();

    expect($denied)->toBe(5);
});
