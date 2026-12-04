<?php

declare(strict_types=1);

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Models\AuditLog;
use App\Models\BaselineVersion;
use App\Models\ChangeRequest;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\ChangeRequestService;
use Database\Seeders\PhaseDeliverableTemplateSeeder;
use Tests\Concerns\RefreshesMongoDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshesMongoDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function requestData(array $overrides = []): array
{
    return [
        'type' => 'costo',
        'title' => 'Ajuste del presupuesto de desarrollo',
        'description' => 'El desarrollo requiere más horas.',
        'justification' => 'El alcance de integración creció.',
        'impact_scope' => 'Sin impacto en el alcance.',
        'impact_schedule' => 'Sin impacto en el cronograma.',
        'impact_cost' => 'Aumenta el costo en 3 000.',
        ...$overrides,
    ];
}

/** @return array<string, mixed> */
function costChange(float $amount = 15000.0): array
{
    return ['op' => 'update', 'item_id' => 'bu1', 'amount' => $amount];
}

beforeEach(function (): void {
    (new PhaseDeliverableTemplateSeeder)->run();
    $this->service = app(ChangeRequestService::class);
    $this->manager = User::factory()->administrador()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = Project::factory()->inPhase(ProjectPhase::SeguimientoControl)->create([
        'manager_id' => (string) $this->manager->getKey(),
        'closed_phase_snapshots' => ['planificacion' => ['artifacts' => ['baseline' => [
            'approach' => 'hibrido',
            'scope' => [['id' => 'sc1', 'code' => '1.1', 'name' => 'Portal web', 'description' => '', 'priority' => 'alta']],
            'schedule' => [['id' => 'ac1', 'name' => 'Diseño', 'start_date' => '2027-01-11', 'end_date' => '2027-02-05', 'is_milestone' => false, 'depends_on' => []]],
            'cost' => ['items' => [['id' => 'bu1', 'name' => 'Desarrollo', 'category' => 'personal', 'amount' => 12000.0]], 'total' => 12000.0],
        ]]]],
    ]);
    $this->id = (string) $this->project->getKey();
});

it('crea una solicitud en borrador con su impacto y la audita', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData(), '127.0.0.1');

    expect($request->status)->toBe(ChangeRequestStatus::Borrador)
        ->and($request->type)->toBe(ChangeRequestType::Costo)
        ->and($request->impact)->toBe(['scope' => 'Sin impacto en el alcance.', 'schedule' => 'Sin impacto en el cronograma.', 'cost' => 'Aumenta el costo en 3 000.'])
        ->and($request->changes)->toBe([])
        ->and($request->created_by)->toBe((string) $this->manager->getKey())
        ->and(AuditLog::query()->where('action', 'change_request.created')->where('entity_type', 'change_request')->count())->toBe(1);
});

it('rechaza datos básicos inválidos', function (array $override, string $message): void {
    expect(fn () => $this->service->create($this->manager, $this->project, requestData($override)))->toThrow(DomainException::class, $message);
})->with([
    'tipo inválido' => [['type' => 'otro'], 'tipo'],
    'sin título' => [['title' => ' '], 'título'],
    'sin descripción' => [['description' => ''], 'descripción'],
    'sin justificación' => [['justification' => ''], 'justificación'],
]);

it('agrega y quita cambios propuestos solo en borrador', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());

    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $request = $this->service->addChange($this->manager, $this->project, $request, ['op' => 'add', 'name' => 'Licencias', 'category' => 'licencias', 'amount' => 500]);
    expect($request->changes)->toHaveCount(2)
        ->and($request->changes[0])->toBe(['op' => 'update', 'item_id' => 'bu1', 'fields' => ['amount' => 15000.0]]);

    $request = $this->service->removeChange($this->manager, $this->project, $request, 0);
    expect($request->changes)->toHaveCount(1)
        ->and($request->changes[0]['fields']['name'])->toBe('Licencias')
        ->and(fn () => $this->service->removeChange($this->manager, $this->project, $request, 9))->toThrow(DomainException::class, 'no existe');

    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $submitted = $this->service->submit($this->manager, $this->project, $request);
    expect(fn () => $this->service->addChange($this->manager, $this->project, $submitted, costChange()))->toThrow(DomainException::class, 'borrador')
        ->and(fn () => $this->service->removeChange($this->manager, $this->project, $submitted, 0))->toThrow(DomainException::class, 'borrador');
});

it('edita la solicitud solo en borrador sin cambiar su tipo y audita los campos modificados', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());

    $updated = $this->service->update($this->manager, $this->project, $request, requestData(['type' => 'alcance', 'title' => 'Nuevo título']));
    $log = AuditLog::query()->where('action', 'change_request.updated')->firstOrFail();

    expect($updated->title)->toBe('Nuevo título')
        ->and($updated->type)->toBe(ChangeRequestType::Costo)
        ->and($log->old_values)->toMatchArray(['title' => 'Ajuste del presupuesto de desarrollo'])
        ->and($log->new_values)->toMatchArray(['title' => 'Nuevo título']);

    $this->service->update($this->manager, $this->project, $updated, requestData(['title' => 'Nuevo título']));
    expect(AuditLog::query()->where('action', 'change_request.updated')->count())->toBe(1);

    $updated = $this->service->addChange($this->manager, $this->project, $updated, costChange());
    $submitted = $this->service->submit($this->manager, $this->project, $updated);
    expect(fn () => $this->service->update($this->manager, $this->project, $submitted, requestData()))->toThrow(DomainException::class, 'borrador');
});

it('exige impacto completo y al menos un cambio para enviar', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData(['impact_cost' => '']));
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    expect(fn () => $this->service->submit($this->manager, $this->project, $request))->toThrow(DomainException::class, 'impacto');

    $empty = $this->service->create($this->manager, $this->project, requestData());
    expect(fn () => $this->service->submit($this->manager, $this->project, $empty))->toThrow(DomainException::class, 'al menos un cambio');
});

it('valida el cambio contra la línea base vigente al enviar', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, ['op' => 'update', 'item_id' => 'inexistente', 'amount' => 10]);

    expect(fn () => $this->service->submit($this->manager, $this->project, $request))->toThrow(DomainException::class, 'no existe')
        ->and($request->refresh()->status)->toBe(ChangeRequestStatus::Borrador);
});

it('envía la solicitud a decisión y registra la fecha', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());

    $submitted = $this->service->submit($this->manager, $this->project, $request);

    expect($submitted->status)->toBe(ChangeRequestStatus::Pendiente)
        ->and($submitted->submitted_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'change_request.submitted')->count())->toBe(1)
        ->and(fn () => $this->service->submit($this->manager, $this->project, $submitted))->toThrow(DomainException::class, 'borrador');
});

it('aprueba una solicitud, crea la versión 2 y registra la decisión', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $request = $this->service->submit($this->manager, $this->project, $request);

    $approved = $this->service->approve($this->superadmin, $this->project, $request, 'Aprobado por el comité.', '127.0.0.1');
    $baseline = app(BaselineService::class);

    expect($approved->status)->toBe(ChangeRequestStatus::Aprobada)
        ->and($approved->decision)->toMatchArray(['by' => (string) $this->superadmin->getKey(), 'by_name' => $this->superadmin->name, 'note' => 'Aprobado por el comité.', 'baseline_version' => 2])
        ->and($baseline->current($this->project)['version'])->toBe(2)
        ->and($baseline->costTotal($this->project))->toBe(15000.0)
        ->and($baseline->version($this->project, 1)['cost']['total'])->toBe(12000.0)
        ->and(AuditLog::query()->where('action', 'change_request.approved')->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'baseline_version.created')->count())->toBe(1);
});

it('no permite que el gerente decida ni que se decida dos veces', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $request = $this->service->submit($this->manager, $this->project, $request);

    expect(fn () => $this->service->approve($this->manager, $this->project, $request))->toThrow(DomainException::class, 'Superadmin')
        ->and(fn () => $this->service->reject($this->manager, $this->project, $request, 'No'))->toThrow(DomainException::class, 'Superadmin');

    $this->service->approve($this->superadmin, $this->project, $request);

    expect(fn () => $this->service->approve($this->superadmin, $this->project, $request->refresh()))->toThrow(DomainException::class, 'pendiente')
        ->and(BaselineVersion::query()->count())->toBe(1);
});

it('ignora una segunda aprobación concurrente sobre una solicitud ya resuelta', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $stale = $this->service->submit($this->manager, $this->project, $request);

    $this->service->approve($this->superadmin, $this->project, ChangeRequest::query()->findOrFail($stale->getKey()));

    // El objeto desactualizado aún cree que está pendiente: la actualización condicionada lo detiene
    expect(fn () => $this->service->approve($this->superadmin, $this->project, $stale))->toThrow(DomainException::class, 'ya fue resuelta')
        ->and(BaselineVersion::query()->count())->toBe(1);
});

it('deja la solicitud pendiente si la versión resultante es inválida', function (): void {
    $first = $this->service->create($this->manager, $this->project, requestData(['type' => 'alcance', 'title' => 'Quitar el portal']));
    $first = $this->service->addChange($this->manager, $this->project, $first, ['op' => 'remove', 'item_id' => 'sc1']);
    $second = $this->service->create($this->manager, $this->project, requestData(['type' => 'alcance', 'title' => 'Renombrar el portal']));
    $second = $this->service->addChange($this->manager, $this->project, $second, ['op' => 'update', 'item_id' => 'sc1', 'name' => 'Portal 2']);
    $first = $this->service->submit($this->manager, $this->project, $first);
    $second = $this->service->submit($this->manager, $this->project, $second);

    $this->service->approve($this->superadmin, $this->project, $first);

    expect(fn () => $this->service->approve($this->superadmin, $this->project, $second))->toThrow(DomainException::class, 'no existe')
        ->and($second->refresh()->status)->toBe(ChangeRequestStatus::Pendiente)
        ->and(BaselineVersion::query()->count())->toBe(1);
});

it('rechaza una solicitud con motivo obligatorio sin crear versión', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $request = $this->service->submit($this->manager, $this->project, $request);

    expect(fn () => $this->service->reject($this->superadmin, $this->project, $request, '  '))->toThrow(DomainException::class, 'motivo');

    $rejected = $this->service->reject($this->superadmin, $this->project, $request, 'Presupuesto agotado.');

    expect($rejected->status)->toBe(ChangeRequestStatus::Rechazada)
        ->and($rejected->decision)->toMatchArray(['note' => 'Presupuesto agotado.', 'by_name' => $this->superadmin->name])
        ->and(BaselineVersion::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'change_request.rejected')->count())->toBe(1)
        ->and(fn () => $this->service->reject($this->superadmin, $this->project, $request->refresh(), 'Otra vez'))->toThrow(DomainException::class, 'pendiente');
});

it('borra solo solicitudes en borrador', function (): void {
    $draft = $this->service->create($this->manager, $this->project, requestData());
    $other = $this->service->addChange($this->manager, $this->project, $this->service->create($this->manager, $this->project, requestData()), costChange());
    $pending = $this->service->submit($this->manager, $this->project, $other);

    expect(fn () => $this->service->delete($this->manager, $this->project, $pending))->toThrow(DomainException::class, 'borrador');

    $this->service->delete($this->manager, $this->project, $draft);

    expect(ChangeRequest::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'change_request.deleted')->count())->toBe(1);
});

it('lista las solicitudes del proyecto de la más reciente a la más antigua', function (): void {
    $this->service->create($this->manager, $this->project, requestData(['title' => 'Primera']));
    $this->service->create($this->manager, $this->project, requestData(['title' => 'Segunda']));
    ChangeRequest::factory()->create(); // otro proyecto

    expect(array_map(static fn (ChangeRequest $request): string => $request->title, $this->service->list($this->project)))->toBe(['Segunda', 'Primera']);
});

it('rechaza solicitudes de otro proyecto y bloquea la escritura fuera de las condiciones', function (): void {
    $foreign = ChangeRequest::factory()->create();
    $archived = Project::factory()->archived()->create();
    $execution = Project::factory()->inPhase(ProjectPhase::Ejecucion)->create();

    expect(fn () => $this->service->update($this->manager, $this->project, $foreign, requestData()))->toThrow(DomainException::class, 'no pertenece')
        ->and(fn () => $this->service->create($this->manager, $archived, requestData()))->toThrow(DomainException::class, 'archivado')
        ->and(fn () => $this->service->create($this->manager, $execution, requestData()))->toThrow(DomainException::class, 'Seguimiento y control');

    PhaseTransition::query()->create([
        'project_id' => $this->id,
        'transition_type' => PhaseTransitionType::Avance->value,
        'from_phase' => ProjectPhase::SeguimientoControl->value,
        'to_phase' => ProjectPhase::Cierre->value,
        'status' => PhaseTransitionStatus::Pendiente->value,
        'requested_by' => 'x', 'requested_by_name' => 'G', 'request_comment' => 'c',
        'requested_at' => now('UTC'),
    ]);

    expect(fn () => $this->service->create($this->manager, $this->project, requestData()))->toThrow(DomainException::class, 'pendiente');
});

it('restaura la solicitud a pendiente si la creación de la versión falla tras reclamarla', function (): void {
    $request = $this->service->create($this->manager, $this->project, requestData());
    $request = $this->service->addChange($this->manager, $this->project, $request, costChange());
    $request = $this->service->submit($this->manager, $this->project, $request);

    // Simula la carrera: justo antes de guardar, otra persona crea la versión 2 y choca el índice único
    $raced = false;
    BaselineVersion::creating(function (BaselineVersion $version) use (&$raced): void {
        if (! $raced) {
            $raced = true;
            BaselineVersion::query()->insert(['project_id' => $version->project_id, 'number' => $version->number, 'scope' => [], 'schedule' => [], 'cost' => ['items' => [], 'total' => 0.0]]);
        }
    });

    expect(fn () => $this->service->approve($this->superadmin, $this->project, $request))->toThrow(DomainException::class, 'al mismo tiempo')
        ->and($request->refresh()->status)->toBe(ChangeRequestStatus::Pendiente)
        ->and($request->decision)->toBeNull()
        ->and(AuditLog::query()->where('action', 'change_request.approved')->count())->toBe(0);
});
