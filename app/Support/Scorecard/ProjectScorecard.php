<?php

declare(strict_types=1);

namespace App\Support\Scorecard;

use App\Enums\CmiPerspective;
use App\Enums\HealthStatus;
use App\Enums\IndicatorStatus;
use App\Models\Project;
use App\Support\ProjectCmi;
use Carbon\CarbonInterface;

/**
 * CMI completo de un proyecto: salud operativa (spec 005) más los indicadores por perspectiva (spec 010).
 */
final readonly class ProjectScorecard
{
    /**
     * @param  list<IndicatorResult>  $indicators
     * @param  array{bac: float, ac: float, ev: float, eac: float|null}|null  $budget
     */
    public function __construct(
        public Project $project,
        public ProjectCmi $operational,
        public array $indicators,
        public HealthStatus $health,
        public ?array $budget,
        public CarbonInterface $generatedAt,
    ) {}

    /**
     * @return array<string, list<IndicatorResult>>
     */
    public function byPerspective(): array
    {
        $grouped = [];
        foreach (CmiPerspective::cases() as $perspective) {
            $grouped[$perspective->value] = array_values(array_filter(
                $this->indicators,
                static fn (IndicatorResult $result): bool => $result->definition->perspective === $perspective,
            ));
        }

        return $grouped;
    }

    public function countWithStatus(IndicatorStatus $status): int
    {
        return count(array_filter($this->indicators, static fn (IndicatorResult $result): bool => $result->status === $status));
    }

    /** Puntuación de 0 a 3 (promedio de gravedad de los indicadores con dato); `null` si ninguno tiene dato. */
    public function score(): ?float
    {
        $rated = array_filter($this->indicators, static fn (IndicatorResult $result): bool => $result->status !== IndicatorStatus::SinDatos);

        return $rated === [] ? null : round(array_sum(array_map(static fn (IndicatorResult $result): int => $result->status->severity(), $rated)) / count($rated), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'project' => ['code' => $this->project->code, 'name' => $this->project->name],
            'generated_at' => $this->generatedAt->format('Y-m-d H:i'),
            'health' => $this->health->label(),
            'operational' => array_map(static fn ($indicator): array => [
                'name' => $indicator->name,
                'status' => $indicator->status->label(),
                'value' => $indicator->value,
                'explanation' => $indicator->explanation,
            ], $this->operational->indicators),
            'perspectives' => array_map(
                static fn (array $items): array => array_map(static fn (IndicatorResult $result): array => $result->toArray(), $items),
                $this->byPerspective(),
            ),
            'budget' => $this->budget,
        ];
    }
}
