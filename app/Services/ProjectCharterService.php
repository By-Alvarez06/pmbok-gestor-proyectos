<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CharterDecisionType;
use App\Enums\CharterStatus;
use App\Enums\ProjectPhase;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;

/**
 * Elaboración, estados y aprobación del acta de constitución (spec 004).
 */
final class ProjectCharterService
{
    private const array DATE_FIELDS = ['preliminary_start_date', 'preliminary_end_date'];

    public function __construct(
        private readonly AuditService $auditService,
        private readonly PhaseEngineService $phaseEngine,
        private readonly InitiationDeliverableSync $deliverableSync,
    ) {}

    public function findFor(Project $project): ?ProjectCharter
    {
        return ProjectCharter::query()->where('project_id', (string) $project->getKey())->first();
    }

    /**
     * Valores iniciales de un acta nueva a partir de los datos preliminares del proyecto (FR-004).
     *
     * @return array<string, mixed>
     */
    public function draftDefaults(Project $project): array
    {
        return [
            'preliminary_budget' => $project->planned_budget,
            'preliminary_start_date' => $project->planned_start_date?->format('Y-m-d'),
        ];
    }

    /**
     * Crea o actualiza el acta. Su estado se calcula según la completitud de los campos obligatorios.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(
        User $actor,
        Project $project,
        array $data,
        ?int $version,
        bool $confirmVoidApproval = false,
        ?string $ipAddress = null,
    ): ProjectCharter {
        $this->assertCharterWritable($project);

        $content = $this->normalize($data);
        $status = $this->isComplete($content) ? CharterStatus::ListaParaAprobacion : CharterStatus::Borrador;
        $charter = $this->findFor($project);

        if (! $charter instanceof ProjectCharter) {
            $charter = ProjectCharter::query()->create([
                ...$content,
                'project_id' => (string) $project->getKey(),
                'status' => $status->value,
                'version' => 1,
                'decisions' => [],
                'created_by' => (string) $actor->getKey(),
                'updated_by' => (string) $actor->getKey(),
            ]);

            $this->auditService->record(
                actor: $actor,
                action: 'project_charter.created',
                entityType: 'project_charter',
                entityId: (string) $charter->getKey(),
                oldValues: null,
                newValues: [...array_filter($content, static fn (mixed $value): bool => $value !== null), 'project_id' => (string) $project->getKey(), 'status' => $status->value],
                ipAddress: $ipAddress,
            );

            $this->deliverableSync->recalculate($project, $actor, 'acta', $ipAddress);

            return $charter;
        }

        $this->assertVersion($charter, $version);

        $wasApproved = $charter->status === CharterStatus::Aprobada;
        if ($wasApproved && ! $confirmVoidApproval) {
            throw new DomainException('El acta está aprobada: confirma que deseas anular la aprobación del sponsor antes de editarla.');
        }

        $previous = $this->contentOf($charter);
        $previousStatus = $charter->status;
        $changes = [
            ...$content,
            'status' => $status->value,
            'updated_by' => (string) $actor->getKey(),
        ];

        if ($wasApproved) {
            $changes['approved_at'] = null;
            $changes['decisions'] = [...$charter->decisionList(), [
                'type' => CharterDecisionType::Anulada->value,
                'sponsor_name' => null,
                'decided_on' => null,
                'comment' => 'Aprobación anulada al editar el acta.',
                'charter_version' => $charter->version,
                'recorded_by' => (string) $actor->getKey(),
                'recorded_by_name' => $actor->name,
                'recorded_at' => CarbonImmutable::now('UTC')->toIso8601String(),
            ]];
        }

        $this->updateIfVersion($charter, $changes);

        [$oldDiff, $newDiff] = $this->diff($previous, $content);
        if ($previousStatus !== $status) {
            $oldDiff['status'] = $previousStatus->value;
            $newDiff['status'] = $status->value;
        }

        if ($oldDiff !== [] || $newDiff !== []) {
            $this->auditService->record(
                actor: $actor,
                action: 'project_charter.updated',
                entityType: 'project_charter',
                entityId: (string) $charter->getKey(),
                oldValues: $oldDiff,
                newValues: $newDiff,
                ipAddress: $ipAddress,
            );
        }

        if ($wasApproved) {
            $this->auditService->record(
                actor: $actor,
                action: 'project_charter.approval_voided',
                entityType: 'project_charter',
                entityId: (string) $charter->getKey(),
                oldValues: ['status' => CharterStatus::Aprobada->value],
                newValues: ['status' => $status->value],
                ipAddress: $ipAddress,
            );
        }

        $this->deliverableSync->recalculate($project, $actor, 'acta', $ipAddress);

        return $charter->refresh();
    }

    /**
     * Registra en nombre del sponsor la aprobación o devolución de un acta lista (FR-011 a FR-014).
     */
    public function decide(
        User $actor,
        Project $project,
        CharterDecisionType $type,
        int $version,
        string $sponsorName,
        CarbonImmutable $decidedOn,
        string $comment,
        ?string $ipAddress = null,
    ): ProjectCharter {
        if ($type === CharterDecisionType::Anulada) {
            throw new DomainException('La anulación solo se produce al editar un acta aprobada.');
        }

        $this->assertCharterWritable($project);
        $charter = $this->findFor($project);

        if (! $charter instanceof ProjectCharter || $charter->status !== CharterStatus::ListaParaAprobacion) {
            throw new DomainException('Solo puede registrarse la decisión del sponsor sobre un acta lista para aprobación.');
        }

        $this->assertVersion($charter, $version);

        $approved = $type === CharterDecisionType::Aprobada;
        $newStatus = $approved ? CharterStatus::Aprobada : CharterStatus::Borrador;
        $decision = [
            'type' => $type->value,
            'sponsor_name' => trim($sponsorName),
            'decided_on' => $decidedOn->format('Y-m-d'),
            'comment' => trim($comment),
            'charter_version' => $charter->version,
            'recorded_by' => (string) $actor->getKey(),
            'recorded_by_name' => $actor->name,
            'recorded_at' => CarbonImmutable::now('UTC')->toIso8601String(),
        ];

        $this->updateIfVersion($charter, [
            'status' => $newStatus->value,
            'approved_at' => $approved ? now('UTC') : null,
            'decisions' => [...$charter->decisionList(), $decision],
            'updated_by' => (string) $actor->getKey(),
        ]);

        $this->auditService->record(
            actor: $actor,
            action: $approved ? 'project_charter.approved' : 'project_charter.returned',
            entityType: 'project_charter',
            entityId: (string) $charter->getKey(),
            oldValues: ['status' => CharterStatus::ListaParaAprobacion->value],
            newValues: [
                'status' => $newStatus->value,
                'sponsor_name' => $decision['sponsor_name'],
                'decided_on' => $decision['decided_on'],
                'comment' => $decision['comment'],
                'charter_version' => $decision['charter_version'],
            ],
            ipAddress: $ipAddress,
        );

        $charter->refresh();

        if ($approved) {
            $this->syncPreliminaryData($actor, $project, $charter, $ipAddress);
        }

        $this->deliverableSync->recalculate($project, $actor, 'acta', $ipAddress);

        return $charter;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function isComplete(array $attributes): bool
    {
        return $this->missingFields($attributes) === [];
    }

    /**
     * Etiquetas en español de los campos obligatorios que faltan.
     *
     * @param  ProjectCharter|array<string, mixed>  $charter
     * @return list<string>
     */
    public function missingFields(ProjectCharter|array $charter): array
    {
        $attributes = $charter instanceof ProjectCharter ? $this->contentOf($charter) : $charter;
        $missing = [];

        foreach (ProjectCharter::REQUIRED_FIELDS as $field => $label) {
            $value = $attributes[$field] ?? null;
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Copia presupuesto y fechas del acta aprobada al proyecto (FR-013).
     */
    private function syncPreliminaryData(User $actor, Project $project, ProjectCharter $charter, ?string $ipAddress): void
    {
        $format = static fn (mixed $date): ?string => $date instanceof CarbonInterface ? $date->format('Y-m-d') : null;
        $old = [
            'planned_budget' => $project->planned_budget,
            'planned_start_date' => $format($project->planned_start_date),
            'planned_end_date' => $format($project->planned_end_date),
        ];
        $new = [
            'planned_budget' => $charter->preliminary_budget,
            'planned_start_date' => $format($charter->preliminary_start_date),
            'planned_end_date' => $format($charter->preliminary_end_date),
        ];

        $project->update([
            'planned_budget' => $charter->preliminary_budget,
            'planned_start_date' => $charter->preliminary_start_date,
            'planned_end_date' => $charter->preliminary_end_date,
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'project.preliminary_data_synced',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            oldValues: $old,
            newValues: $new,
            ipAddress: $ipAddress,
        );
    }

    private function assertCharterWritable(Project $project): void
    {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($project->current_phase !== ProjectPhase::Inicio) {
            throw new DomainException('El acta solo puede modificarse mientras el proyecto está en la fase de Inicio.');
        }

        if ($this->phaseEngine->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso de fase pendiente; no puedes modificar el acta hasta que la PMO la resuelva.');
        }
    }

    private function assertVersion(ProjectCharter $charter, ?int $version): void
    {
        if ($version !== $charter->version) {
            throw new DomainException('El acta cambió mientras la revisabas; vuelve a cargarla antes de continuar.');
        }
    }

    /**
     * Actualización condicional atómica por versión (bloqueo optimista, research R6).
     *
     * @param  array<string, mixed>  $changes
     */
    private function updateIfVersion(ProjectCharter $charter, array $changes): void
    {
        $changes['version'] = $charter->version + 1;
        $changes['updated_at'] = now('UTC');

        foreach (self::DATE_FIELDS as $field) {
            if (isset($changes[$field]) && is_string($changes[$field])) {
                $changes[$field] = CarbonImmutable::parse($changes[$field], 'UTC')->startOfDay();
            }
        }

        $updated = ProjectCharter::query()
            ->where('_id', $charter->getKey())
            ->where('version', $charter->version)
            ->update($changes);

        if ($updated === 0) {
            throw new DomainException('El acta cambió mientras la revisabas; vuelve a cargarla antes de continuar.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        $content = [];

        foreach (ProjectCharter::CONTENT_FIELDS as $field) {
            $value = $data[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value) === '' ? null : trim($value);
            }

            if ($field === 'preliminary_budget' && $value !== null) {
                $value = round((float) $value, 2);
            }

            if (in_array($field, self::DATE_FIELDS, true) && $value instanceof CarbonInterface) {
                $value = $value->format('Y-m-d');
            }

            $content[$field] = $value;
        }

        return $content;
    }

    /**
     * @return array<string, mixed>
     */
    private function contentOf(ProjectCharter $charter): array
    {
        $content = [];

        foreach (ProjectCharter::CONTENT_FIELDS as $field) {
            $value = $charter->getAttribute($field);
            $content[$field] = $value instanceof CarbonInterface ? $value->format('Y-m-d') : $value;
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function diff(array $before, array $after): array
    {
        $old = [];
        $new = [];

        foreach ($after as $field => $value) {
            if (($before[$field] ?? null) != $value) {
                $old[$field] = $before[$field] ?? null;
                $new[$field] = $value;
            }
        }

        return [$old, $new];
    }
}
