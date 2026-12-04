<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Http\Requests\IncidentRequest;
use App\Http\Requests\ReopenIncidentRequest;
use App\Http\Requests\ResolveIncidentRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\IncidentService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de incidentes de ejecución.
 */
final class IncidentController extends Controller
{
    public function __construct(
        private readonly IncidentService $incidentService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $incidents = $this->incidentService->list($project);
        $tasks = ProjectTask::query()->where('project_id', (string) $project->getKey())->orderBy('created_at')->get();

        $editId = $request->query('editar');
        $editing = collect($incidents)->first(static fn (Incident $incident): bool => is_string($editId) && (string) $incident->getKey() === $editId);

        return view('projects.execution.incidents', [
            'project' => $project,
            'readiness' => $readiness,
            'incidents' => $incidents,
            'tasks' => $tasks,
            'taskNames' => $tasks->pluck('name', 'id')->all(),
            'priorities' => IncidentPriority::cases(),
            'openCount' => count(array_filter($incidents, static fn (Incident $incident): bool => $incident->status === IncidentStatus::Abierto)),
            'criticalOpen' => count(array_filter($incidents, static fn (Incident $incident): bool => $incident->status === IncidentStatus::Abierto && $incident->priority === IncidentPriority::Critica)),
            'editing' => $editing,
            'canEdit' => $actor->can('editExecution', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function store(IncidentRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->incidentService->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.incidents.index', $project)->with('status', 'Incidente registrado.');
    }

    public function update(IncidentRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        $this->ensureBelongs($project, $incident);

        try {
            $this->incidentService->update($this->actor($request), $project, $incident, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.incidents.index', $project)->with('status', 'Incidente actualizado.');
    }

    public function resolve(ResolveIncidentRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        $this->ensureBelongs($project, $incident);

        try {
            $this->incidentService->resolve($this->actor($request), $project, $incident, (string) $request->validated('resolution'), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.incidents.index', $project)->with('status', 'Incidente resuelto.');
    }

    public function reopen(ReopenIncidentRequest $request, Project $project, Incident $incident): RedirectResponse
    {
        $this->ensureBelongs($project, $incident);
        $note = $request->validated('note');

        try {
            $this->incidentService->reopen($this->actor($request), $project, $incident, is_string($note) ? $note : null, $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.incidents.index', $project)->with('status', 'Incidente reabierto.');
    }

    public function destroy(Request $request, Project $project, Incident $incident): RedirectResponse
    {
        Gate::authorize('editExecution', $project);
        $this->ensureBelongs($project, $incident);

        try {
            $this->incidentService->delete($this->actor($request), $project, $incident, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.incidents.index', $project)->with('status', 'Incidente eliminado.');
    }

    private function ensureBelongs(Project $project, Incident $incident): void
    {
        abort_unless($incident->project_id === (string) $project->getKey(), 404);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
