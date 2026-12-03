<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\WorkEntry;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Lectura de avance y costo real de la ejecución para el valor ganado de la spec 008.
 * El avance se pondera por la duración planificada de cada tarea en días (fin − inicio + 1).
 */
final class ExecutionMetricsService
{
    /**
     * @return array{hours: float, cost: float}
     */
    public function totals(Project $project): array
    {
        $totals = ['hours' => 0.0, 'cost' => 0.0];
        foreach ($this->entries($project) as $entry) {
            $totals['hours'] += $entry->hours;
            $totals['cost'] += $entry->cost;
        }

        return ['hours' => round($totals['hours'], 2), 'cost' => round($totals['cost'], 2)];
    }

    /**
     * @return array<string, array{hours: float, cost: float}>
     */
    public function totalsByTask(Project $project): array
    {
        $byTask = [];
        foreach ($this->entries($project) as $entry) {
            $byTask[$entry->task_id] ??= ['hours' => 0.0, 'cost' => 0.0];
            $byTask[$entry->task_id]['hours'] += $entry->hours;
            $byTask[$entry->task_id]['cost'] += $entry->cost;
        }

        return array_map(static fn (array $total): array => ['hours' => round($total['hours'], 2), 'cost' => round($total['cost'], 2)], $byTask);
    }

    /** Costo real acumulado (AC) de las entradas con fecha menor o igual a la indicada. */
    public function actualCostTo(Project $project, CarbonInterface $date): float
    {
        $cutoff = $date->format('Y-m-d');
        $cost = 0.0;
        foreach ($this->entries($project) as $entry) {
            if ($entry->date <= $cutoff) {
                $cost += $entry->cost;
            }
        }

        return round($cost, 2);
    }

    /** Avance actual del proyecto, de 0 a 100. */
    public function weightedProgress(Project $project): float
    {
        return $this->weighted($project, null);
    }

    /** Avance del proyecto a una fecha de corte según el historial de cada tarea. */
    public function weightedProgressAt(Project $project, CarbonInterface $date): float
    {
        return $this->weighted($project, $date->format('Y-m-d'));
    }

    /**
     * @return array<string, int>
     */
    public function taskCounts(Project $project): array
    {
        $counts = [];
        foreach (TaskStatus::cases() as $status) {
            $counts[$status->value] = 0;
        }

        foreach ($this->tasks($project) as $task) {
            $counts[$task->status->value]++;
        }

        return $counts;
    }

    private function weighted(Project $project, ?string $cutoff): float
    {
        $weights = 0;
        $sum = 0;
        foreach ($this->tasks($project) as $task) {
            $weight = $this->days($task);
            $weights += $weight;
            $sum += $weight * ($cutoff === null ? $task->progress : $this->progressAt($task, $cutoff));
        }

        return $weights === 0 ? 0.0 : round($sum / $weights, 2);
    }

    private function progressAt(ProjectTask $task, string $cutoff): int
    {
        if ($task->progress_history === []) {
            return $task->progress;
        }

        $progress = 0;
        foreach ($task->progress_history as $entry) {
            if ($entry['date'] <= $cutoff) {
                $progress = $entry['progress'];
            }
        }

        return $progress;
    }

    private function days(ProjectTask $task): int
    {
        $start = CarbonImmutable::parse($task->start_date, 'UTC');
        $end = CarbonImmutable::parse($task->end_date, 'UTC');

        return max(1, (int) abs($start->diffInDays($end)) + 1);
    }

    /**
     * @return iterable<int, ProjectTask>
     */
    private function tasks(Project $project): iterable
    {
        return ProjectTask::query()->where('project_id', (string) $project->getKey())->get();
    }

    /**
     * @return iterable<int, WorkEntry>
     */
    private function entries(Project $project): iterable
    {
        return WorkEntry::query()->where('project_id', (string) $project->getKey())->get(['task_id', 'date', 'hours', 'cost']);
    }
}
