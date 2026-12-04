<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\WorkEntryRequest;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Models\WorkEntry;
use App\Services\BaselineService;
use App\Services\ExecutionMetricsService;
use App\Services\PhaseEngineService;
use App\Services\WorkEntryService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de horas y costos reales.
 */
final class WorkEntryController extends Controller
{
    public function __construct(
        private readonly WorkEntryService $entryService,
        private readonly ExecutionMetricsService $metrics,
        private readonly PhaseEngineService $phaseEngine,
        private readonly BaselineService $baseline,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $entries = $this->entryService->list($project);
        $tasks = ProjectTask::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->get();

        $editId = $request->query('editar');
        $editing = collect($entries)->first(static fn (WorkEntry $entry): bool => is_string($editId) && (string) $entry->getKey() === $editId);

        return view('projects.execution.entries', [
            'project' => $project,
            'readiness' => $readiness,
            'entries' => $entries,
            'tasks' => $tasks,
            'taskNames' => $tasks->pluck('name', 'id')->all(),
            'totals' => $this->metrics->totals($project),
            'totalsByTask' => $this->metrics->totalsByTask($project),
            'team' => $this->baseline->team($project),
            'editing' => $editing,
            'canEdit' => $actor->can('editExecution', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function store(WorkEntryRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->entryService->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.entries.index', $project)->with('status', 'Registro de trabajo añadido.');
    }

    public function update(WorkEntryRequest $request, Project $project, WorkEntry $entry): RedirectResponse
    {
        $this->ensureBelongs($project, $entry);

        try {
            $this->entryService->update($this->actor($request), $project, $entry, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.entries.index', $project)->with('status', 'Registro de trabajo actualizado.');
    }

    public function destroy(Request $request, Project $project, WorkEntry $entry): RedirectResponse
    {
        Gate::authorize('editExecution', $project);
        $this->ensureBelongs($project, $entry);

        try {
            $this->entryService->delete($this->actor($request), $project, $entry, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.entries.index', $project)->with('status', 'Registro de trabajo eliminado.');
    }

    private function ensureBelongs(Project $project, WorkEntry $entry): void
    {
        abort_unless($entry->project_id === (string) $project->getKey(), 404);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
