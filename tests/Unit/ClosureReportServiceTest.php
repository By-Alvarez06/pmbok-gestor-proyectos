<?php

declare(strict_types=1);

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\ClosureReport;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\ClosureReportService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(ClosureReportService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->project = reportProject();
    $this->project->update(['manager_id' => (string) $this->manager->getKey()]);
});

it('genera el informe y lo audita', function (): void {
    expect($this->service->current($this->project))->toBeNull();

    $report = $this->service->generate($this->manager, $this->project, '127.0.0.1');

    expect($report->generation)->toBe(1)
        ->and($report->generated_by_name)->toBe($this->manager->name)
        ->and($report->scope['planned'])->toBe(2)
        ->and($this->service->current($this->project)?->getKey())->toBe($report->getKey());

    $log = AuditLog::query()->where('action', 'closure_report.generated')->firstOrFail();
    expect($log->old_values)->toBeNull()
        ->and($log->new_values['generation'])->toBe(1);
});

it('al regenerar reemplaza el contenido, incrementa la generación y audita el valor anterior', function (): void {
    $first = $this->service->generate($this->manager, $this->project);
    $second = $this->service->generate($this->manager, $this->project);

    expect(ClosureReport::query()->count())->toBe(1)
        ->and($second->getKey())->toBe($first->getKey())
        ->and($second->generation)->toBe(2);

    $log = AuditLog::query()->where('action', 'closure_report.generated')->orderByDesc('_id')->firstOrFail();
    expect($log->old_values['generation'])->toBe(1)
        ->and($log->new_values['generation'])->toBe(2);
});

it('recalcula cie-aceptacion-informe-final al generar', function (): void {
    $this->service->generate($this->manager, $this->project);

    $states = $this->project->refresh()->deliverableStates();
    expect($states)->toHaveCount(2);
});

it('bloquea la generación con proyecto archivado, fuera de Cierre o con solicitud pendiente', function (): void {
    expect(fn () => $this->service->generate($this->manager, Project::factory()->archived()->create()))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->generate($this->manager, Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create()))->toThrow(DomainException::class, 'Cierre');

    PhaseTransition::query()->create([
        'project_id' => (string) $this->project->getKey(),
        'transition_type' => PhaseTransitionType::CierreFinal->value,
        'from_phase' => ProjectPhase::Cierre->value,
        'to_phase' => null,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    expect(fn () => $this->service->generate($this->manager, $this->project))->toThrow(DomainException::class, 'pendiente');
});
