<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RiskTrackingStatus;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Seguimiento de riesgos durante el proyecto: los del plan congelado y los que surgen después (spec 008, US3).
 */
final class RiskTrackingService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ControlGuard $guard,
        private readonly BaselineService $baseline,
        private readonly ControlDeliverableSync $deliverableSync,
    ) {}

    /**
     * @return list<RiskTracking>
     */
    public function list(Project $project): array
    {
        return RiskTracking::query()->where('project_id', (string) $project->getKey())->orderBy('_id')->get()->all();
    }

    /**
     * Crea el seguimiento de cada riesgo del plan que aún no lo tiene (idempotente).
     */
    public function ensureForProject(User $actor, Project $project, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);

        $id = (string) $project->getKey();
        $existing = RiskTracking::query()->where('project_id', $id)->whereNotNull('risk_id')->pluck('risk_id')->all();
        $created = false;

        foreach ($this->baseline->risks($project) as $risk) {
            $riskId = (string) ($risk['id'] ?? '');
            if ($riskId === '' || in_array($riskId, $existing, true)) {
                continue;
            }

            try {
                $tracking = RiskTracking::query()->create([
                    'project_id' => $id,
                    'risk_id' => $riskId,
                    'source' => 'plan',
                    'description' => (string) ($risk['description'] ?? ''),
                    'probability' => (int) ($risk['probability'] ?? 0) ?: null,
                    'impact' => (int) ($risk['impact'] ?? 0) ?: null,
                    'response' => (string) ($risk['response'] ?? ''),
                    'owner' => (string) ($risk['owner'] ?? ''),
                    'status' => RiskTrackingStatus::Identificado->value,
                    'trigger' => null,
                    'incident_id' => null,
                    'change_request_id' => null,
                    'history' => [$this->entry(RiskTrackingStatus::Identificado, $actor, 'Tomado del plan de Planificación.')],
                    'created_by' => (string) $actor->getKey(),
                ]);
            } catch (BulkWriteException) {
                continue; // otra solicitud lo creó al mismo tiempo
            }

            $created = true;
            $this->audit($actor, 'risk_tracking.created', $tracking, null, ['source' => 'plan', 'risk_id' => $riskId, 'description' => $tracking->description], $ipAddress);
        }

        if ($created) {
            $this->deliverableSync->recalculate($project, $actor, 'riesgo', $ipAddress);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, Project $project, array $data, ?string $ipAddress = null): RiskTracking
    {
        $this->guard->assertWritable($project);

        $description = $this->text($data, 'description');
        if ($description === '') {
            throw new DomainException('Indica la descripción del riesgo.');
        }

        $tracking = RiskTracking::query()->create([
            'project_id' => (string) $project->getKey(),
            'risk_id' => null,
            'source' => 'nuevo',
            'description' => $description,
            'probability' => $this->scale($data, 'probability', 'La probabilidad'),
            'impact' => $this->scale($data, 'impact', 'El impacto'),
            'response' => $this->text($data, 'response'),
            'owner' => $this->text($data, 'owner'),
            'status' => RiskTrackingStatus::Identificado->value,
            'trigger' => $this->text($data, 'trigger') ?: null,
            'incident_id' => null,
            'change_request_id' => null,
            'history' => [$this->entry(RiskTrackingStatus::Identificado, $actor, 'Riesgo nuevo identificado durante el proyecto.')],
            'created_by' => (string) $actor->getKey(),
        ]);

        $this->audit($actor, 'risk_tracking.created', $tracking, null, ['source' => 'nuevo', 'description' => $description], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'riesgo', $ipAddress);

        return $tracking;
    }

    /**
     * @param  array<string, mixed>  $data  `status`, y opcionalmente `trigger`, `note`, `incident_id`, `change_request_id`
     */
    public function changeStatus(User $actor, Project $project, RiskTracking $tracking, array $data, ?string $ipAddress = null): RiskTracking
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $tracking);

        $status = RiskTrackingStatus::tryFrom($this->text($data, 'status'));
        if (! $status instanceof RiskTrackingStatus) {
            throw new DomainException('Selecciona un estado válido para el riesgo.');
        }

        $incidentId = $this->text($data, 'incident_id');
        if ($incidentId !== '' && ! Incident::query()->where('_id', $incidentId)->where('project_id', (string) $project->getKey())->exists()) {
            throw new DomainException('El incidente indicado no pertenece a este proyecto.');
        }

        $changeId = $this->text($data, 'change_request_id');
        if ($changeId !== '' && ! ChangeRequest::query()->where('_id', $changeId)->where('project_id', (string) $project->getKey())->exists()) {
            throw new DomainException('La solicitud de cambio indicada no pertenece a este proyecto.');
        }

        $previous = $tracking->status;
        $note = $this->text($data, 'note');
        $tracking->update([
            'status' => $status->value,
            'trigger' => $this->text($data, 'trigger') ?: $tracking->trigger,
            'incident_id' => $incidentId ?: $tracking->incident_id,
            'change_request_id' => $changeId ?: $tracking->change_request_id,
            'history' => [...$tracking->history, $this->entry($status, $actor, $note !== '' ? $note : null)],
        ]);

        $this->audit($actor, 'risk_tracking.status_changed', $tracking, ['status' => $previous->value], ['status' => $status->value, 'note' => $note !== '' ? $note : null, 'incident_id' => $tracking->incident_id, 'change_request_id' => $tracking->change_request_id], $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'riesgo', $ipAddress);

        return $tracking;
    }

    public function delete(User $actor, Project $project, RiskTracking $tracking, ?string $ipAddress = null): void
    {
        $this->guard->assertWritable($project);
        $this->assertBelongs($project, $tracking);

        if ($tracking->source === 'plan') {
            throw new DomainException('Los riesgos del plan no se pueden borrar: cámbialos a «Cerrado» cuando dejen de aplicar.');
        }

        $before = ['description' => $tracking->description, 'status' => $tracking->status->value];
        $tracking->delete();

        $this->audit($actor, 'risk_tracking.deleted', $tracking, $before, null, $ipAddress);
        $this->deliverableSync->recalculate($project, $actor, 'riesgo', $ipAddress);
    }

    private function assertBelongs(Project $project, RiskTracking $tracking): void
    {
        if ($tracking->project_id !== (string) $project->getKey()) {
            throw new DomainException('El riesgo no pertenece a este proyecto.');
        }
    }

    /**
     * @return array{status: string, at: string, by_name: string, note: string|null}
     */
    private function entry(RiskTrackingStatus $status, User $actor, ?string $note): array
    {
        return ['status' => $status->value, 'at' => CarbonImmutable::now('UTC')->toIso8601String(), 'by_name' => $actor->name, 'note' => $note];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function scale(array $data, string $key, string $label): int
    {
        $value = $data[$key] ?? null;
        $number = is_numeric($value) ? (int) $value : 0;
        if ($number < 1 || $number > 5) {
            throw new DomainException($label.' debe estar entre 1 y 5.');
        }

        return $number;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? trim($data[$key]) : '';
    }

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    private function audit(User $actor, string $action, RiskTracking $tracking, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        $this->auditService->record(
            actor: $actor,
            action: $action,
            entityType: 'risk_tracking',
            entityId: (string) $tracking->getKey(),
            oldValues: $oldValues,
            newValues: $newValues === null ? null : ['project_id' => $tracking->project_id, ...$newValues],
            ipAddress: $ipAddress,
        );
    }
}
