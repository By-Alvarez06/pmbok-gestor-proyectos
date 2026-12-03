<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\HealthStatus;
use App\Enums\ProjectPhase;
use App\Models\Project;

/**
 * CMI calculado de un proyecto.
 */
final readonly class ProjectCmi
{
    /**
     * @param  list<HealthIndicator>  $indicators
     * @param  list<array{name: string, required: bool, completed: bool}>  $deliverables
     */
    public function __construct(
        public Project $project,
        public ProjectPhase $phase,
        public int $daysInPhase,
        public int $requiredTotal,
        public int $requiredCompleted,
        public array $deliverables,
        public array $indicators,
        public HealthStatus $health,
    ) {}

    public function requiredPending(): int
    {
        return $this->requiredTotal - $this->requiredCompleted;
    }

    /** Explicación del indicador más grave, para listados de alertas. */
    public function worstReason(): string
    {
        $worst = null;
        foreach ($this->indicators as $indicator) {
            if (! $worst instanceof HealthIndicator || $indicator->status->severity() > $worst->status->severity()) {
                $worst = $indicator;
            }
        }

        return $worst instanceof HealthIndicator ? $worst->name.': '.$worst->explanation : 'Proyecto archivado.';
    }
}
