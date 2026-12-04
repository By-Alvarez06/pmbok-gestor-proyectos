<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;

/**
 * Punto único de lectura de las líneas base congeladas al aprobar la Planificación (spec 006).
 * Solo lectura: las líneas base nunca se editan; la spec 008 las versionará mediante cambios aprobados.
 */
final class BaselineService
{
    /**
     * @return array<string, mixed>|null
     */
    public function current(Project $project): ?array
    {
        $snapshot = $project->closedPhaseSnapshots()['planificacion'] ?? null;
        $artifacts = is_array($snapshot) && is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        $baseline = $artifacts['baseline'] ?? null;

        return is_array($baseline) ? $baseline : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function scopeItems(Project $project): array
    {
        return $this->list($project, 'scope');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function activities(Project $project): array
    {
        return $this->list($project, 'schedule');
    }

    /**
     * Equipo congelado junto con el resto del plan al aprobarse la Planificación.
     *
     * @return list<array<string, mixed>>
     */
    public function team(Project $project): array
    {
        $snapshot = $project->closedPhaseSnapshots()['planificacion'] ?? null;
        $plan = is_array($snapshot) && is_array($snapshot['artifacts']['plan'] ?? null) ? $snapshot['artifacts']['plan'] : [];
        $team = $plan['team'] ?? [];

        return is_array($team) ? array_values(array_filter($team, 'is_array')) : [];
    }

    /**
     * Criterios de calidad y aceptación congelados con el resto del plan.
     *
     * @return list<array<string, mixed>>
     */
    public function quality(Project $project): array
    {
        $snapshot = $project->closedPhaseSnapshots()['planificacion'] ?? null;
        $plan = is_array($snapshot) && is_array($snapshot['artifacts']['plan'] ?? null) ? $snapshot['artifacts']['plan'] : [];
        $quality = $plan['quality'] ?? [];

        return is_array($quality) ? array_values(array_filter($quality, 'is_array')) : [];
    }

    public function costTotal(Project $project): float
    {
        $cost = $this->current($project)['cost'] ?? null;

        return is_array($cost) ? (float) ($cost['total'] ?? 0) : 0.0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(Project $project, string $key): array
    {
        $items = $this->current($project)[$key] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }
}
