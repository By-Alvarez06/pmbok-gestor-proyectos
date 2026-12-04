<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BaselineVersion;
use App\Models\Project;

/**
 * Punto único de lectura de las líneas base (spec 006) y de sus versiones (spec 008).
 * La versión 1 es la instantánea congelada al aprobar la Planificación; las posteriores nacen de solicitudes
 * de cambio aprobadas. Solo lectura: nada de lo leído aquí se modifica.
 */
final class BaselineService
{
    /**
     * Línea base vigente: la versión de mayor número o, si no hay cambios aprobados, la instantánea (versión 1).
     * Incluye la clave `version`.
     *
     * @return array<string, mixed>|null
     */
    public function current(Project $project): ?array
    {
        $latest = BaselineVersion::query()->where('project_id', (string) $project->getKey())->orderBy('number', 'desc')->first();
        if ($latest instanceof BaselineVersion) {
            return $this->fromVersion($latest);
        }

        return $this->initial($project);
    }

    /**
     * Historial de versiones en orden: la 1 (Planificación) y las creadas por cambios aprobados.
     *
     * @return list<array{number: int, source: string, change_request_id: string|null, created_at: string|null}>
     */
    public function versions(Project $project): array
    {
        if ($this->initial($project) === null) {
            return [];
        }

        $versions = [['number' => 1, 'source' => 'planificacion', 'change_request_id' => null, 'created_at' => null]];
        $stored = BaselineVersion::query()->where('project_id', (string) $project->getKey())->orderBy('number')->get();
        foreach ($stored as $version) {
            $versions[] = [
                'number' => (int) $version->number,
                'source' => 'cambio',
                'change_request_id' => $version->change_request_id,
                'created_at' => $version->created_at?->toIso8601String(),
            ];
        }

        return $versions;
    }

    /**
     * Contenido de una versión concreta, o `null` si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function version(Project $project, int $number): ?array
    {
        if ($number === 1) {
            return $this->initial($project);
        }

        $version = BaselineVersion::query()->where('project_id', (string) $project->getKey())->where('number', $number)->first();

        return $version instanceof BaselineVersion ? $this->fromVersion($version) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function initial(Project $project): ?array
    {
        $snapshot = $project->closedPhaseSnapshots()['planificacion'] ?? null;
        $artifacts = is_array($snapshot) && is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        $baseline = $artifacts['baseline'] ?? null;

        return is_array($baseline) ? [...$baseline, 'version' => 1] : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function fromVersion(BaselineVersion $version): array
    {
        return [
            'approach' => $version->approach,
            'approach_rationale' => $version->approach_rationale,
            'scope' => $version->scope,
            'schedule' => $version->schedule,
            'cost' => $version->cost,
            'version' => (int) $version->number,
            'change_request_id' => $version->change_request_id,
        ];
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
     * Riesgos del plan congelados al aprobar la Planificación.
     *
     * @return list<array<string, mixed>>
     */
    public function risks(Project $project): array
    {
        $snapshot = $project->closedPhaseSnapshots()['planificacion'] ?? null;
        $plan = is_array($snapshot) && is_array($snapshot['artifacts']['plan'] ?? null) ? $snapshot['artifacts']['plan'] : [];
        $risks = $plan['risks'] ?? [];

        return is_array($risks) ? array_values(array_filter($risks, 'is_array')) : [];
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
