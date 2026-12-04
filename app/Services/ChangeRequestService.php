<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Throwable;

/**
 * Solicitudes de cambio sobre la línea base y su decisión por el comité (Superadmin) (spec 008, US2).
 */
final class ChangeRequestService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ControlGuard $guard,
        private readonly BaselineVersionService $versions,
        private readonly ControlDeliverableSync $deliverableSync,
    ) {}

    /**
     * Solicitudes del proyecto, de la más reciente a la más antigua.
     *
     * @return list<ChangeRequest>
     */
    public function list(Project $project): array
    {
        return ChangeRequest::query()->where('project_id', (string) $project->getKey())->orderByDesc('_id')->get()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): ChangeRequest
    {
        $this->guard->assertWritable($project);

        $type = ChangeRequestType::tryFrom($this->text($data, 'type'));
        if (! $type instanceof ChangeRequestType) {
            throw new DomainException('Selecciona el tipo de solicitud: alcance, cronograma o costo.');
        }

        $request = ChangeRequest::query()->create([
            'project_id' => (string) $project->getKey(),
            'type' => $type->value,
            ...$this->basics($data),
            'changes' => [],
            'status' => ChangeRequestStatus::Borrador->value,
            'decision' => null,
            'submitted_at' => null,
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'change_request.created', $request, null, $this->snapshot($request), $ipAddress);

        return $request;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Project $project, ChangeRequest $request, array $data, ?string $ipAddress = null): ChangeRequest
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);
        $this->assertDraft($request, 'editar');

        $before = $this->snapshot($request);
        $request->update($this->basics($data));
        $after = $this->snapshot($request->refresh());

        $changed = array_keys(array_filter($after, static fn (mixed $value, string $field): bool => ($before[$field] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
        if ($changed !== []) {
            $this->audit($actor, 'change_request.updated', $request, array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)), $ipAddress);
        }

        return $request;
    }

    /**
     * Agrega un cambio propuesto; se normaliza según el tipo de la solicitud.
     *
     * @param  array<string, mixed>  $raw
     */
    public function addChange(User $actor, Project $project, ChangeRequest $request, array $raw, ?string $ipAddress = null): ChangeRequest
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);
        $this->assertDraft($request, 'modificar los cambios de');

        $change = $this->versions->normalize($request->type, $raw);
        $request->update(['changes' => [...$request->changes, $change]]);

        $this->audit($actor, 'change_request.updated', $request, null, ['change_added' => $change, 'changes_count' => count($request->changes)], $ipAddress);

        return $request;
    }

    public function removeChange(User $actor, Project $project, ChangeRequest $request, int $index, ?string $ipAddress = null): ChangeRequest
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);
        $this->assertDraft($request, 'modificar los cambios de');

        $changes = $request->changes;
        if (! isset($changes[$index])) {
            throw new DomainException('El cambio indicado no existe.');
        }

        $removed = $changes[$index];
        array_splice($changes, $index, 1);
        $request->update(['changes' => $changes]);

        $this->audit($actor, 'change_request.updated', $request, ['change_removed' => $removed], ['changes_count' => count($changes)], $ipAddress);

        return $request;
    }

    public function submit(User $actor, Project $project, ChangeRequest $request, ?string $ipAddress = null): ChangeRequest
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);
        $this->assertDraft($request, 'enviar');

        foreach (['scope', 'schedule', 'cost'] as $area) {
            if (trim((string) ($request->impact[$area] ?? '')) === '') {
                throw new DomainException('El análisis de impacto debe cubrir alcance, cronograma y costo.');
            }
        }

        if ($request->changes === []) {
            throw new DomainException('Agrega al menos un cambio a la solicitud antes de enviarla.');
        }

        $this->versions->validate($project, $request);

        $request->update(['status' => ChangeRequestStatus::Pendiente->value, 'submitted_at' => CarbonImmutable::now('UTC')->toIso8601String()]);

        $this->audit($actor, 'change_request.submitted', $request, ['status' => ChangeRequestStatus::Borrador->value], ['status' => ChangeRequestStatus::Pendiente->value], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'cambio', $ipAddress);

        return $request;
    }

    public function approve(User $actor, Project $project, ChangeRequest $request, ?string $note = null, ?string $ipAddress = null): ChangeRequest
    {
        $this->assertCanDecide($actor, $project, $request);

        // Falla antes de reclamar la solicitud si el cambio ya no se puede aplicar
        $this->versions->validate($project, $request);

        $decision = $this->decision($actor, $note);
        $this->claim($request, ChangeRequestStatus::Aprobada, $decision);

        try {
            $version = $this->versions->createFrom($project, $request, $actor, $ipAddress);
        } catch (Throwable $exception) {
            ChangeRequest::query()->where('_id', $request->getKey())->update(['status' => ChangeRequestStatus::Pendiente->value, 'decision' => null]);
            throw $exception;
        }

        $request->update(['decision' => [...$decision, 'baseline_version' => (int) $version->number]]);

        $this->audit($actor, 'change_request.approved', $request, ['status' => ChangeRequestStatus::Pendiente->value], ['status' => ChangeRequestStatus::Aprobada->value, 'baseline_version' => (int) $version->number, 'note' => $decision['note']], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'cambio', $ipAddress);

        return $request->refresh();
    }

    public function reject(User $actor, Project $project, ChangeRequest $request, string $note, ?string $ipAddress = null): ChangeRequest
    {
        $this->assertCanDecide($actor, $project, $request);

        if (trim($note) === '') {
            throw new DomainException('Indica el motivo del rechazo.');
        }

        $decision = $this->decision($actor, $note);
        $this->claim($request, ChangeRequestStatus::Rechazada, $decision);

        $this->audit($actor, 'change_request.rejected', $request, ['status' => ChangeRequestStatus::Pendiente->value], ['status' => ChangeRequestStatus::Rechazada->value, 'note' => $decision['note']], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'cambio', $ipAddress);

        return $request->refresh();
    }

    public function delete(User $actor, Project $project, ChangeRequest $request, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);
        $this->assertDraft($request, 'borrar');

        $before = $this->snapshot($request);
        $request->delete();

        $this->audit($actor, 'change_request.deleted', $request, $before, null, $ipAddress);
    }

    private function assertCanDecide(User $actor, Project $project, ChangeRequest $request): void
    {
        if (! $actor->isSuperadmin()) {
            throw new DomainException('Solo el Superadmin puede decidir solicitudes de cambio.');
        }

        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $request);

        if ($request->status !== ChangeRequestStatus::Pendiente) {
            throw new DomainException('Solo se puede decidir una solicitud pendiente.');
        }
    }

    /**
     * Pasa la solicitud de pendiente a su estado final solo si sigue pendiente en la base (decisión atómica).
     *
     * @param  array<string, mixed>  $decision
     */
    private function claim(ChangeRequest $request, ChangeRequestStatus $status, array $decision): void
    {
        $claimed = ChangeRequest::query()
            ->where('_id', $request->getKey())
            ->where('status', ChangeRequestStatus::Pendiente->value)
            ->update(['status' => $status->value, 'decision' => $decision]);

        if ($claimed === 0) {
            throw new DomainException('La solicitud ya fue resuelta por otra persona.');
        }
    }

    /**
     * @return array{by: string, by_name: string, at: string, note: string|null}
     */
    private function decision(User $actor, ?string $note): array
    {
        return [
            'by' => (string) $actor->getKey(),
            'by_name' => $actor->name,
            'at' => CarbonImmutable::now('UTC')->toIso8601String(),
            'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ];
    }

    private function assertBelongs(Project $project, ChangeRequest $request): void
    {
        if ($request->project_id !== (string) $project->getKey()) {
            throw new DomainException('La solicitud no pertenece a este proyecto.');
        }
    }

    private function assertDraft(ChangeRequest $request, string $verb): void
    {
        if ($request->status !== ChangeRequestStatus::Borrador) {
            throw new DomainException('Solo se puede '.$verb.' una solicitud en borrador.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, description: string, justification: string, impact: array{scope: string, schedule: string, cost: string}}
     */
    private function basics(array $data): array
    {
        if ($this->text($data, 'title') === '') {
            throw new DomainException('Indica el título de la solicitud.');
        }
        if ($this->text($data, 'description') === '') {
            throw new DomainException('Indica la descripción del cambio.');
        }
        if ($this->text($data, 'justification') === '') {
            throw new DomainException('Indica la justificación del cambio.');
        }

        return [
            'title' => $this->text($data, 'title'),
            'description' => $this->text($data, 'description'),
            'justification' => $this->text($data, 'justification'),
            'impact' => [
                'scope' => $this->text($data, 'impact_scope'),
                'schedule' => $this->text($data, 'impact_schedule'),
                'cost' => $this->text($data, 'impact_cost'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ChangeRequest $request): array
    {
        return [
            'change_request_id' => (string) $request->getKey(),
            'type' => $request->type->value,
            'title' => $request->title,
            'description' => $request->description,
            'justification' => $request->justification,
            'impact' => $request->impact,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, ChangeRequest $request, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'change_request',
            entityId: (string) $request->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $request->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
