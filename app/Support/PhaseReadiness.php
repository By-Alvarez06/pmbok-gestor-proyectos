<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;

/**
 * Objeto de valor con el estado de cumplimiento y elegibilidad de transición de un proyecto.
 */
final readonly class PhaseReadiness
{
    /**
     * @param  list<array{
     *     template: PhaseDeliverableTemplate,
     *     template_id: string,
     *     completed: bool,
     *     evidence_note: ?string,
     *     completed_at: ?string,
     *     completed_by_name: ?string
     * }>  $deliverables
     * @param  list<PhaseDeliverableTemplate>  $missingRequired
     * @param  list<array{
     *     phase: ProjectPhase,
     *     state: string,
     *     snapshot: ?array<string, mixed>
     * }>  $phasesSummary
     */
    public function __construct(
        public ProjectPhase $currentPhase,
        public ProjectStatus $projectStatus,
        public int $requiredTotal,
        public int $requiredCompleted,
        public array $deliverables,
        public array $missingRequired,
        public ?PhaseTransition $pendingTransition,
        public ?PhaseTransition $latestRejectedTransition,
        public bool $canRequestAdvance,
        public array $phasesSummary,
    ) {}
}
