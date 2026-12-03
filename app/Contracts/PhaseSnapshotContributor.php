<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\ProjectPhase;
use App\Models\Project;

/**
 * Aporta artefactos propios de una fase a su instantánea congelada al aprobarse el paso.
 */
interface PhaseSnapshotContributor
{
    public function phase(): ProjectPhase;

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Project $project): array;
}
