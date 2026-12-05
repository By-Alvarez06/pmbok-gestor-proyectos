<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliverableAcceptanceStatus;
use App\Enums\HealthStatus;
use App\Enums\IncidentStatus;
use App\Enums\ProjectPhase;
use App\Enums\RiskLevel;
use App\Enums\RiskTrackingStatus;
use App\Enums\TaskStatus;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\PerformanceMeasurement;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\ProjectTask;
use App\Models\RiskTracking;
use App\Models\SponsorSatisfaction;
use App\Models\TeamMovement;
use App\Models\TrainingSession;
use App\Support\Scorecard\IndicatorResult;
use App\Support\Scorecard\ProjectScorecard;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * CMI completo de un proyecto en cuatro perspectivas (spec 010). Reutiliza los cálculos de las specs 005, 007 y 008;
 * no almacena nada: todo se calcula desde los registros vigentes.
 */
final class ScorecardService
{
    public function __construct(
        private readonly CmiService $cmiService,
        private readonly ScorecardSettingsService $settings,
        private readonly ScorecardEvaluator $evaluator,
        private readonly EarnedValueService $earnedValue,
        private readonly BaselineService $baseline,
    ) {}

    public function forProject(Project $project, ?CarbonInterface $now = null): ProjectScorecard
    {
        $now ??= CarbonImmutable::now('UTC');
        $operational = $this->cmiService->forProject($project, $now);
        $measure = $this->earnedValue->measure($project, $now);
        $reached = $project->isArchived() || $project->current_phase->order() >= ProjectPhase::Ejecucion->order();

        $results = [];
        foreach ($this->settings->all() as $definition) {
            $value = $definition->needsExecution && ! $reached ? null : $this->value($definition->key, $project, $measure);
            $series = $this->series($definition->key, $project);
            [$trend, $delta] = $this->evaluator->trend($definition, $series);
            $results[] = new IndicatorResult($definition, $value, $this->evaluator->status($definition, $value), $trend, $delta, $series);
        }

        return new ProjectScorecard(
            project: $project,
            operational: $operational,
            indicators: $results,
            health: $project->isArchived() ? HealthStatus::Archivado : $this->health($operational->health, $results),
            budget: $measure === null ? null : ['bac' => $measure['bac'], 'ac' => $measure['ac'], 'ev' => $measure['ev'], 'eac' => $measure['eac']],
            generatedAt: $now,
        );
    }

    /**
     * @param  list<IndicatorResult>  $results
     */
    private function health(HealthStatus $operational, array $results): HealthStatus
    {
        $worst = $operational;
        foreach ($results as $result) {
            $health = $result->status->toHealth();
            if ($health instanceof HealthStatus && $health->severity() > $worst->severity()) {
                $worst = $health;
            }
        }

        return $worst;
    }

    /**
     * @param  array<string, mixed>|null  $measure
     */
    private function value(string $key, Project $project, ?array $measure): ?float
    {
        $id = (string) $project->getKey();
        $bac = (float) ($measure['bac'] ?? 0);

        return match ($key) {
            'cpi' => $measure['cpi'] ?? null,
            'spi' => $measure['spi'] ?? null,
            'budget_deviation' => $bac > 0 ? round(($measure['ac'] - $measure['ev']) / $bac * 100, 2) : null,
            'eac_vs_bac' => $bac > 0 && ($measure['eac'] ?? null) !== null ? round($measure['eac'] / $bac * 100, 2) : null,
            'deliverables_accepted' => $this->deliverablesAccepted($id),
            'sponsor_satisfaction' => $this->latestSatisfaction($id),
            'client_incidents_open' => (float) Incident::query()->where('project_id', $id)->where('status', IncidentStatus::Abierto->value)->count(),
            'milestones_met' => $this->milestonesMet($project),
            'changes_rejected_rate' => $this->rejectedRate($id),
            'high_risks_open' => (float) $this->highRisksOpen($id),
            'lessons_count' => (float) LessonLearned::query()->where('project_id', $id)->count(),
            'training_hours' => TrainingSession::query()->where('project_id', $id)->exists() ? round((float) TrainingSession::query()->where('project_id', $id)->sum('hours'), 2) : null,
            'team_turnover' => $this->turnover($project),
            default => null,
        };
    }

    private function deliverablesAccepted(string $id): ?float
    {
        $total = ProjectDeliverable::query()->where('project_id', $id)->count();
        if ($total === 0) {
            return null;
        }

        $accepted = ProjectDeliverable::query()->where('project_id', $id)->where('status', DeliverableAcceptanceStatus::Aceptado->value)->count();

        return round($accepted / $total * 100, 2);
    }

    private function latestSatisfaction(string $id): ?float
    {
        $last = SponsorSatisfaction::query()->where('project_id', $id)->orderByDesc('date')->orderByDesc('_id')->first();

        return $last instanceof SponsorSatisfaction ? (float) $last->score : null;
    }

    private function milestonesMet(Project $project): ?float
    {
        $milestones = array_values(array_filter($this->baseline->activities($project), static fn (array $activity): bool => ! empty($activity['is_milestone'])));
        if ($milestones === []) {
            return null;
        }

        $done = ProjectTask::query()->where('project_id', (string) $project->getKey())->where('source_type', 'activity')
            ->where('status', TaskStatus::Hecha->value)->pluck('source_id')->all();
        $met = count(array_filter($milestones, static fn (array $milestone): bool => in_array($milestone['id'] ?? null, $done, true)));

        return round($met / count($milestones) * 100, 2);
    }

    private function rejectedRate(string $id): ?float
    {
        $rejected = ChangeRequest::query()->where('project_id', $id)->where('status', ChangeRequestStatus::Rechazada->value)->count();
        $approved = ChangeRequest::query()->where('project_id', $id)->where('status', ChangeRequestStatus::Aprobada->value)->count();

        return $rejected + $approved === 0 ? null : round($rejected / ($rejected + $approved) * 100, 2);
    }

    private function highRisksOpen(string $id): int
    {
        $open = [RiskTrackingStatus::Identificado->value, RiskTrackingStatus::Vigilado->value, RiskTrackingStatus::Materializado->value];

        return RiskTracking::query()->where('project_id', $id)->whereIn('status', $open)->get()
            ->filter(static fn (RiskTracking $risk): bool => RiskLevel::fromSeverity((int) $risk->probability * (int) $risk->impact) === RiskLevel::Alto)
            ->count();
    }

    private function turnover(Project $project): ?float
    {
        $id = (string) $project->getKey();
        $departures = TeamMovement::query()->where('project_id', $id)->where('type', 'baja')->count();
        $arrivals = TeamMovement::query()->where('project_id', $id)->where('type', 'alta')->count();
        $size = count($this->baseline->team($project));
        $base = $size > 0 ? $size : $departures + $arrivals;

        return $base === 0 ? null : round($departures / $base * 100, 2);
    }

    /**
     * Serie histórica de un indicador a partir de mediciones guardadas y registros fechados.
     *
     * @return list<array{date: string, value: float}>
     */
    private function series(string $key, Project $project): array
    {
        $id = (string) $project->getKey();

        if (in_array($key, ['cpi', 'spi', 'budget_deviation', 'eac_vs_bac'], true)) {
            $points = [];
            $rows = PerformanceMeasurement::query()->where('project_id', $id)->orderBy('cutoff_date')->get();
            foreach ($rows as $row) {
                $bac = (float) $row->bac;
                $value = match ($key) {
                    'cpi' => $row->cpi,
                    'spi' => $row->spi,
                    'budget_deviation' => $bac > 0 ? ((float) $row->ac - (float) $row->ev) / $bac * 100 : null,
                    default => $bac > 0 && $row->eac !== null ? (float) $row->eac / $bac * 100 : null,
                };
                if ($value !== null) {
                    $points[] = ['date' => (string) $row->cutoff_date, 'value' => round((float) $value, 2)];
                }
            }

            return $points;
        }

        return match ($key) {
            'sponsor_satisfaction' => array_map(
                static fn (SponsorSatisfaction $row): array => ['date' => (string) $row->date, 'value' => (float) $row->score],
                SponsorSatisfaction::query()->where('project_id', $id)->orderBy('date')->get()->all(),
            ),
            'training_hours' => $this->cumulative(TrainingSession::query()->where('project_id', $id)->orderBy('date')->get()->all()),
            default => [],
        };
    }

    /**
     * @param  list<TrainingSession>  $sessions
     * @return list<array{date: string, value: float}>
     */
    private function cumulative(array $sessions): array
    {
        $total = 0.0;
        $points = [];
        foreach ($sessions as $session) {
            $total += (float) $session->hours;
            $points[] = ['date' => (string) $session->date, 'value' => round($total, 2)];
        }

        return $points;
    }
}
