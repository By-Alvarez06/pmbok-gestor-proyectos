<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PhaseTransitionStatus;
use App\Enums\PhaseTransitionType;
use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Support\PhaseReadiness;
use Carbon\CarbonImmutable;
use DomainException;

/**
 * Motor secuencial de fases PMBOK 7 con validación de entregables obligatorios,
 * aprobación formal, congelación de instantáneas y bloqueo de saltos/retrocesos.
 */
final class PhaseEngineService
{
    public function __construct(
        private readonly AuditService $auditService,
    ) {}

    public function evaluate(Project $project): PhaseReadiness
    {
        $templates = PhaseDeliverableTemplate::query()
            ->where('phase', $project->current_phase->value)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $states = $project->deliverableStates();
        $deliverables = [];
        $missingRequired = [];
        $requiredTotal = 0;
        $requiredCompleted = 0;

        foreach ($templates as $template) {
            $templateId = (string) $template->getKey();
            $entry = is_array($states[$templateId] ?? null) ? $states[$templateId] : [];
            $isCompleted = (bool) ($entry['completed'] ?? false);

            if ($template->is_required) {
                $requiredTotal++;
                if ($isCompleted) {
                    $requiredCompleted++;
                } else {
                    $missingRequired[] = $template;
                }
            }

            $deliverables[] = [
                'template' => $template,
                'template_id' => $templateId,
                'completed' => $isCompleted,
                'evidence_note' => isset($entry['evidence_note']) && is_string($entry['evidence_note']) ? $entry['evidence_note'] : null,
                'completed_at' => isset($entry['completed_at']) && is_string($entry['completed_at']) ? $entry['completed_at'] : null,
                'completed_by_name' => isset($entry['completed_by_name']) && is_string($entry['completed_by_name']) ? $entry['completed_by_name'] : null,
            ];
        }

        $pendingTransition = PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', PhaseTransitionStatus::Pendiente->value)
            ->orderByDesc('requested_at')
            ->first();

        $latestRejectedTransition = PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', PhaseTransitionStatus::Rechazada->value)
            ->orderByDesc('decided_at')
            ->first();

        $snapshots = $project->closedPhaseSnapshots();
        $phasesSummary = [];

        foreach (ProjectPhase::ordered() as $phaseOption) {
            $snapshot = $snapshots[$phaseOption->value] ?? null;

            $state = match (true) {
                $project->isArchived() => 'completed',
                $phaseOption->order() < $project->current_phase->order() => 'completed',
                $phaseOption === $project->current_phase => 'current',
                default => 'pending',
            };

            $phasesSummary[] = [
                'phase' => $phaseOption,
                'state' => $state,
                'snapshot' => $snapshot,
            ];
        }

        return new PhaseReadiness(
            currentPhase: $project->current_phase,
            projectStatus: $project->status,
            requiredTotal: $requiredTotal,
            requiredCompleted: $requiredCompleted,
            deliverables: $deliverables,
            missingRequired: $missingRequired,
            pendingTransition: $pendingTransition instanceof PhaseTransition ? $pendingTransition : null,
            latestRejectedTransition: $latestRejectedTransition instanceof PhaseTransition ? $latestRejectedTransition : null,
            canRequestAdvance: $project->isActive()
                && ! $pendingTransition instanceof PhaseTransition
                && $missingRequired === [],
            phasesSummary: $phasesSummary,
        );
    }

    public function toggleDeliverable(
        User $actor,
        Project $project,
        PhaseDeliverableTemplate $template,
        bool $completed,
        ?string $evidenceNote = null,
        ?string $ipAddress = null,
    ): Project {
        if ($project->isArchived()) {
            throw new DomainException('El proyecto está archivado en modo de solo lectura.');
        }

        if ($template->phase !== $project->current_phase || ! $template->is_active) {
            throw new DomainException('Solo puedes actualizar entregables activos de la fase actual.');
        }

        if ($this->hasPendingTransition($project)) {
            throw new DomainException('Existe una solicitud de paso pendiente de revisión; no puedes modificar entregables hasta su resolución.');
        }

        $templateId = (string) $template->getKey();
        $states = $project->deliverableStates();
        $previous = is_array($states[$templateId] ?? null) ? $states[$templateId] : ['completed' => false, 'evidence_note' => null];
        $cleanNote = $evidenceNote !== null && trim($evidenceNote) !== '' ? trim($evidenceNote) : null;

        $states[$templateId] = $completed
            ? [
                'completed' => true,
                'evidence_note' => $cleanNote,
                'completed_at' => CarbonImmutable::now('UTC')->toIso8601String(),
                'completed_by' => (string) $actor->getKey(),
                'completed_by_name' => $actor->name,
            ]
            : [
                'completed' => false,
                'evidence_note' => $cleanNote,
                'completed_at' => null,
                'completed_by' => null,
                'completed_by_name' => null,
            ];

        $project->update(['deliverable_states' => $states]);

        $this->auditService->record(
            actor: $actor,
            action: 'project.deliverable_updated',
            entityType: 'project',
            entityId: (string) $project->getKey(),
            oldValues: [
                'template_id' => $templateId,
                'completed' => (bool) ($previous['completed'] ?? false),
                'evidence_note' => $previous['evidence_note'] ?? null,
            ],
            newValues: [
                'template_id' => $templateId,
                'deliverable_name' => $template->name,
                'phase' => $project->current_phase->value,
                'completed' => $completed,
                'evidence_note' => $cleanNote,
            ],
            ipAddress: $ipAddress,
        );

        return $project;
    }

    public function requestTransition(
        User $actor,
        Project $project,
        string $comment,
        ?string $ipAddress = null,
    ): PhaseTransition {
        if ($project->isArchived()) {
            throw new DomainException('No se pueden solicitar pasos de fase en un proyecto archivado.');
        }

        $readiness = $this->evaluate($project);

        if ($readiness->pendingTransition !== null) {
            throw new DomainException('Ya existe una solicitud de paso de fase pendiente de aprobación.');
        }

        if ($readiness->missingRequired !== []) {
            throw new DomainException('No puedes solicitar el paso de fase mientras queden entregables obligatorios pendientes.');
        }

        $nextPhase = $project->current_phase->next();
        $transitionType = $nextPhase instanceof ProjectPhase
            ? PhaseTransitionType::Avance
            : PhaseTransitionType::CierreFinal;

        $transition = PhaseTransition::query()->create([
            'project_id' => (string) $project->getKey(),
            'transition_type' => $transitionType->value,
            'from_phase' => $project->current_phase->value,
            'to_phase' => $nextPhase?->value,
            'status' => PhaseTransitionStatus::Pendiente->value,
            'requested_by' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'request_comment' => trim($comment),
            'requested_at' => CarbonImmutable::now('UTC'),
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'phase_transition.requested',
            entityType: 'phase_transition',
            entityId: (string) $transition->getKey(),
            oldValues: null,
            newValues: [
                'project_id' => (string) $project->getKey(),
                'from_phase' => $transition->from_phase->value,
                'to_phase' => $transition->to_phase?->value,
                'transition_type' => $transition->transition_type->value,
                'request_comment' => $transition->request_comment,
            ],
            ipAddress: $ipAddress,
        );

        return $transition;
    }

    public function approveTransition(
        User $actor,
        PhaseTransition $transition,
        string $comment,
        ?string $ipAddress = null,
    ): PhaseTransition {
        if ($transition->status !== PhaseTransitionStatus::Pendiente) {
            throw new DomainException('La transición ya fue resuelta anteriormente.');
        }

        $project = $transition->project;
        if (! $project instanceof Project || $project->isArchived()) {
            throw new DomainException('El proyecto asociado no admite aprobaciones de fase.');
        }

        if ($project->current_phase !== $transition->from_phase) {
            throw new DomainException('La fase actual del proyecto ya no coincide con la solicitud.');
        }

        $readiness = $this->evaluate($project);
        if ($readiness->missingRequired !== []) {
            throw new DomainException('Existen entregables obligatorios pendientes en la fase actual.');
        }

        $now = CarbonImmutable::now('UTC');
        $cleanComment = trim($comment);

        $transition->update([
            'status' => PhaseTransitionStatus::Aprobada->value,
            'reviewed_by' => (string) $actor->getKey(),
            'reviewed_by_name' => $actor->name,
            'decision_comment' => $cleanComment,
            'decided_at' => $now,
        ]);

        $snapshots = $project->closedPhaseSnapshots();
        $snapshots[$transition->from_phase->value] = [
            'transition_id' => (string) $transition->getKey(),
            'approved_at' => $now->toIso8601String(),
            'approved_by' => (string) $actor->getKey(),
            'approved_by_name' => $actor->name,
            'comment' => $cleanComment,
            'deliverables' => array_map(
                static fn (array $item): array => [
                    'template_id' => $item['template_id'],
                    'code' => $item['template']->code,
                    'name' => $item['template']->name,
                    'is_required' => $item['template']->is_required,
                    'completed' => $item['completed'],
                    'evidence_note' => $item['evidence_note'],
                ],
                $readiness->deliverables,
            ),
        ];

        $previousPhase = $project->current_phase->value;
        $previousStatus = $project->status->value;

        if ($transition->transition_type === PhaseTransitionType::CierreFinal) {
            $project->update([
                'status' => ProjectStatus::Archivado->value,
                'closed_at' => $now,
                'closed_phase_snapshots' => $snapshots,
            ]);
        } else {
            $targetPhase = $transition->to_phase ?? $project->current_phase->next();
            if (! $targetPhase instanceof ProjectPhase) {
                throw new DomainException('No se pudo determinar la fase consecutiva destino.');
            }

            $project->update([
                'current_phase' => $targetPhase->value,
                'closed_phase_snapshots' => $snapshots,
            ]);
        }

        $this->auditService->record(
            actor: $actor,
            action: 'phase_transition.approved',
            entityType: 'phase_transition',
            entityId: (string) $transition->getKey(),
            oldValues: [
                'project_id' => (string) $project->getKey(),
                'current_phase' => $previousPhase,
                'status' => $previousStatus,
            ],
            newValues: [
                'project_id' => (string) $project->getKey(),
                'from_phase' => $transition->from_phase->value,
                'to_phase' => $transition->to_phase?->value,
                'status' => PhaseTransitionStatus::Aprobada->value,
                'decision_comment' => $cleanComment,
            ],
            ipAddress: $ipAddress,
        );

        return $transition;
    }

    public function rejectTransition(
        User $actor,
        PhaseTransition $transition,
        string $comment,
        ?string $ipAddress = null,
    ): PhaseTransition {
        if ($transition->status !== PhaseTransitionStatus::Pendiente) {
            throw new DomainException('La transición ya fue resuelta anteriormente.');
        }

        $cleanComment = trim($comment);

        $transition->update([
            'status' => PhaseTransitionStatus::Rechazada->value,
            'reviewed_by' => (string) $actor->getKey(),
            'reviewed_by_name' => $actor->name,
            'decision_comment' => $cleanComment,
            'decided_at' => CarbonImmutable::now('UTC'),
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'phase_transition.rejected',
            entityType: 'phase_transition',
            entityId: (string) $transition->getKey(),
            oldValues: ['status' => PhaseTransitionStatus::Pendiente->value],
            newValues: [
                'project_id' => $transition->project_id,
                'from_phase' => $transition->from_phase->value,
                'to_phase' => $transition->to_phase?->value,
                'status' => PhaseTransitionStatus::Rechazada->value,
                'decision_comment' => $cleanComment,
            ],
            ipAddress: $ipAddress,
        );

        return $transition;
    }

    public function rollbackPhase(
        User $actor,
        Project $project,
        string $comment,
        ?string $ipAddress = null,
    ): PhaseTransition {
        if ($project->isArchived()) {
            throw new DomainException('No se puede retroceder un proyecto archivado.');
        }

        $previousPhase = $project->current_phase->previous();
        if (! $previousPhase instanceof ProjectPhase) {
            throw new DomainException('El proyecto ya se encuentra en la fase inicial.');
        }

        if ($this->hasPendingTransition($project)) {
            throw new DomainException('Resuelve primero la solicitud de paso pendiente antes de ejecutar un retroceso.');
        }

        $now = CarbonImmutable::now('UTC');
        $cleanComment = trim($comment);
        $fromPhase = $project->current_phase;

        $transition = PhaseTransition::query()->create([
            'project_id' => (string) $project->getKey(),
            'transition_type' => PhaseTransitionType::Retroceso->value,
            'from_phase' => $fromPhase->value,
            'to_phase' => $previousPhase->value,
            'status' => PhaseTransitionStatus::Aprobada->value,
            'requested_by' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
            'request_comment' => $cleanComment,
            'requested_at' => $now,
            'reviewed_by' => (string) $actor->getKey(),
            'reviewed_by_name' => $actor->name,
            'decision_comment' => $cleanComment,
            'decided_at' => $now,
        ]);

        $project->update([
            'current_phase' => $previousPhase->value,
        ]);

        $this->auditService->record(
            actor: $actor,
            action: 'phase_transition.rolled_back',
            entityType: 'phase_transition',
            entityId: (string) $transition->getKey(),
            oldValues: ['current_phase' => $fromPhase->value],
            newValues: [
                'project_id' => (string) $project->getKey(),
                'from_phase' => $fromPhase->value,
                'to_phase' => $previousPhase->value,
                'decision_comment' => $cleanComment,
            ],
            ipAddress: $ipAddress,
        );

        return $transition;
    }

    private function hasPendingTransition(Project $project): bool
    {
        return PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', PhaseTransitionStatus::Pendiente->value)
            ->exists();
    }
}
