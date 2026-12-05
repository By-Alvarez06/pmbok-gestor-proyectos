<?php

declare(strict_types=1);

namespace App\Support\Scorecard;

use App\Enums\IndicatorStatus;
use App\Models\Project;
use Carbon\CarbonInterface;

/**
 * CMI del portafolio: ranking de salud y presupuesto total frente al ejecutado (spec 010).
 */
final readonly class PortfolioScorecard
{
    /**
     * @param  list<array{position: int, scorecard: ProjectScorecard, manager: string}>  $ranking
     * @param  list<array{project: Project, bac: float, ac: float, percent: float|null}>  $budgetRows
     * @param  list<Project>  $withoutBaseline
     */
    public function __construct(
        public array $ranking,
        public array $budgetRows,
        public array $withoutBaseline,
        public float $totalBudget,
        public float $totalActual,
        public int $archived,
        public CarbonInterface $generatedAt,
    ) {}

    public function executedPercent(): ?float
    {
        return $this->totalBudget > 0 ? round($this->totalActual / $this->totalBudget * 100, 1) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'generated_at' => $this->generatedAt->format('Y-m-d H:i'),
            'ranking' => array_map(static fn (array $row): array => [
                'position' => $row['position'],
                'project' => $row['scorecard']->project->code.' · '.$row['scorecard']->project->name,
                'manager' => $row['manager'],
                'phase' => $row['scorecard']->project->current_phase->label(),
                'health' => $row['scorecard']->health->label(),
                'score' => $row['scorecard']->score(),
                'red' => $row['scorecard']->countWithStatus(IndicatorStatus::Rojo),
                'amber' => $row['scorecard']->countWithStatus(IndicatorStatus::Ambar),
            ], $this->ranking),
            'budget' => [
                'total_budget' => $this->totalBudget,
                'total_actual' => $this->totalActual,
                'executed_percent' => $this->executedPercent(),
                'rows' => array_map(static fn (array $row): array => [
                    'project' => $row['project']->code.' · '.$row['project']->name,
                    'bac' => $row['bac'],
                    'ac' => $row['ac'],
                    'percent' => $row['percent'],
                ], $this->budgetRows),
                'without_baseline' => array_map(static fn ($project): string => $project->code.' · '.$project->name, $this->withoutBaseline),
            ],
        ];
    }
}
