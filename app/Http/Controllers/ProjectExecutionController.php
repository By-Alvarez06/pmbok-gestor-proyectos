<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\ExecutionMetricsService;
use App\Services\PhaseEngineService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del tablero de ejecución.
 */
final class ProjectExecutionController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly PhaseEngineService $phaseEngine,
        private readonly BaselineService $baseline,
        private readonly ExecutionMetricsService $metrics,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $board = $this->taskService->board($project);

        $editId = $request->query('editar');
        $editing = is_string($editId) ? ProjectTask::query()->where('project_id', (string) $project->getKey())->where('_id', $editId)->first() : null;

        return view('projects.execution.show', [
            'project' => $project,
            'readiness' => $readiness,
            'board' => $board,
            'statuses' => TaskStatus::cases(),
            'total' => array_sum(array_map('count', $board)),
            'totals' => $this->metrics->totals($project),
            'progress' => $this->metrics->weightedProgress($project),
            'canEdit' => $actor->can('editExecution', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
            'editing' => $editing,
            'hasBaseline' => $this->baseline->current($project) !== null,
            'activities' => $this->baseline->activities($project),
            'scopeItems' => $this->baseline->scopeItems($project),
            'team' => $this->baseline->team($project),
        ]);
    }
}
