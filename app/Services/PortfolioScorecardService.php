<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IndicatorStatus;
use App\Models\Project;
use App\Models\User;
use App\Support\Scorecard\PortfolioScorecard;
use App\Support\Scorecard\ProjectScorecard;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Ranking de salud y presupuesto del portafolio (spec 010, US4).
 */
final class PortfolioScorecardService
{
    private const string NO_MANAGER = 'Sin gerente asignado';

    public function __construct(private readonly ScorecardService $scorecards) {}

    public function build(?CarbonInterface $now = null): PortfolioScorecard
    {
        $now ??= CarbonImmutable::now('UTC');
        $projects = Project::query()->get();
        $managers = User::query()->whereIn('_id', $projects->pluck('manager_id')->filter()->unique()->all())->get()
            ->keyBy(static fn (User $user): string => (string) $user->getKey());

        $active = [];
        $budgetRows = [];
        $without = [];
        $totalBudget = 0.0;
        $totalActual = 0.0;
        $archived = 0;

        foreach ($projects as $project) {
            $scorecard = $this->scorecards->forProject($project, $now);
            if ($project->isArchived()) {
                $archived++;
            } else {
                $manager = $managers->get((string) $project->manager_id);
                $active[] = ['scorecard' => $scorecard, 'manager' => $manager instanceof User ? $manager->name : self::NO_MANAGER];
            }

            if ($scorecard->budget === null) {
                $without[] = $project;

                continue;
            }

            $bac = $scorecard->budget['bac'];
            $ac = $scorecard->budget['ac'];
            $totalBudget += $bac;
            $totalActual += $ac;
            $budgetRows[] = ['project' => $project, 'bac' => $bac, 'ac' => $ac, 'percent' => $bac > 0 ? round($ac / $bac * 100, 1) : null];
        }

        usort($active, fn (array $a, array $b): int => $this->rankKey($b['scorecard']) <=> $this->rankKey($a['scorecard']) ?: strcmp($a['scorecard']->project->name, $b['scorecard']->project->name));

        $ranking = [];
        foreach ($active as $index => $row) {
            $ranking[] = ['position' => $index + 1] + $row;
        }

        return new PortfolioScorecard($ranking, $budgetRows, $without, round($totalBudget, 2), round($totalActual, 2), $archived, $now);
    }

    /**
     * Clave de gravedad (mayor = peor): salud, indicadores en rojo, ámbar y puntuación media.
     *
     * @return array{0: int, 1: int, 2: int, 3: float}
     */
    private function rankKey(ProjectScorecard $scorecard): array
    {
        return [
            $scorecard->health->severity(),
            $scorecard->countWithStatus(IndicatorStatus::Rojo),
            $scorecard->countWithStatus(IndicatorStatus::Ambar),
            $scorecard->score() ?? 0.0,
        ];
    }
}
