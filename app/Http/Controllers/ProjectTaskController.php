<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Http\Requests\MoveTaskRequest;
use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\TaskService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controlador delgado de las tareas de ejecución.
 */
final class ProjectTaskController extends Controller
{
    public function __construct(private readonly TaskService $taskService) {}

    public function store(TaskRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->taskService->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.show', $project)->with('status', 'Tarea añadida.');
    }

    public function update(TaskRequest $request, Project $project, ProjectTask $task): RedirectResponse
    {
        $this->ensureBelongs($project, $task);

        try {
            $this->taskService->update($this->actor($request), $project, $task, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.show', $project)->with('status', 'Tarea actualizada.');
    }

    public function move(MoveTaskRequest $request, Project $project, ProjectTask $task): RedirectResponse
    {
        $this->ensureBelongs($project, $task);
        $validated = $request->validated();
        $progress = isset($validated['progress']) ? (int) $validated['progress'] : null;

        try {
            $this->taskService->move($this->actor($request), $project, $task, TaskStatus::from((string) $validated['status']), $progress, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.show', $project)->with('status', 'Tarea movida.');
    }

    public function destroy(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        Gate::authorize('editExecution', $project);
        $this->ensureBelongs($project, $task);

        try {
            $this->taskService->delete($this->actor($request), $project, $task, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.show', $project)->with('status', 'Tarea eliminada.');
    }

    private function ensureBelongs(Project $project, ProjectTask $task): void
    {
        abort_unless($task->project_id === (string) $project->getKey(), 404);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
