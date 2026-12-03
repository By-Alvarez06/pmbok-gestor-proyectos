<?php

declare(strict_types=1);

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;
use App\Policies\PhaseDeliverableTemplatePolicy;
use App\Services\AuditService;
use App\Services\DeliverableCatalogService;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

it('autoriza en PhaseDeliverableTemplatePolicy únicamente al Superadmin activo', function (): void {
    $policy = new PhaseDeliverableTemplatePolicy;
    $superadmin = User::factory()->superadmin()->create();
    $inactiveSuperadmin = User::factory()->superadmin()->inactive()->create();
    $manager = User::factory()->administrador()->create();
    $template = PhaseDeliverableTemplate::factory()->create();

    expect($policy->viewAny($superadmin))->toBeTrue()
        ->and($policy->create($superadmin))->toBeTrue()
        ->and($policy->update($superadmin, $template))->toBeTrue()
        ->and($policy->toggleActive($superadmin, $template))->toBeTrue()
        ->and($policy->viewAny($manager))->toBeFalse()
        ->and($policy->create($manager))->toBeFalse()
        ->and($policy->update($manager, $template))->toBeFalse()
        ->and($policy->toggleActive($manager, $template))->toBeFalse()
        ->and($policy->viewAny($inactiveSuperadmin))->toBeFalse()
        ->and($policy->create($inactiveSuperadmin))->toBeFalse();
});

it('crea, actualiza y alterna estado de plantillas en DeliverableCatalogService registrando auditoría', function (): void {
    $actor = User::factory()->superadmin()->create();
    $service = new DeliverableCatalogService(new AuditService);

    $template = $service->create($actor, [
        'code' => '  INI-PLAN-BENEFICIOS ',
        'phase' => ProjectPhase::Inicio->value,
        'name' => 'Plan de gestión de beneficios',
        'description' => 'Define el valor esperado al cierre.',
        'performance_domains' => [PerformanceDomain::Entrega->value, PerformanceDomain::Interesados->value],
        'is_required' => true,
        'sort_order' => 4,
    ], '127.0.0.1');

    expect($template->code)->toBe('ini-plan-beneficios')
        ->and($template->phase)->toBe(ProjectPhase::Inicio)
        ->and($template->is_required)->toBeTrue()
        ->and($template->is_active)->toBeTrue()
        ->and($template->performanceDomainEnums())->toHaveCount(2);

    $service->update($actor, $template, [
        'code' => 'ini-plan-beneficios',
        'phase' => ProjectPhase::Planificacion->value,
        'name' => 'Plan actualizado de beneficios',
        'description' => 'Actualizado',
        'performance_domains' => [PerformanceDomain::Medicion->value],
        'is_required' => false,
        'sort_order' => 6,
    ], '127.0.0.1');

    $template->refresh();
    expect($template->phase)->toBe(ProjectPhase::Planificacion)
        ->and($template->is_required)->toBeFalse()
        ->and($template->sort_order)->toBe(6);

    $service->toggleActive($actor, $template, '127.0.0.1');
    expect($template->fresh()?->is_active)->toBeFalse();

    $service->toggleActive($actor, $template->fresh() ?? $template, '127.0.0.1');
    expect($template->fresh()?->is_active)->toBeTrue();

    expect(AuditLog::query()->where('action', 'deliverable_template.created')->where('entity_id', (string) $template->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'deliverable_template.updated')->where('entity_id', (string) $template->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'deliverable_template.deactivated')->where('entity_id', (string) $template->getKey())->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'deliverable_template.activated')->where('entity_id', (string) $template->getKey())->exists())->toBeTrue();
});
