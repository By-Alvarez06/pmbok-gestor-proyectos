<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AcceptanceDecisionRequest;
use App\Http\Requests\ReopenDeliverableRequest;
use App\Models\Project;
use App\Models\ProjectDeliverable;
use App\Models\User;
use App\Services\DeliverableAcceptanceService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de la presentación y aceptación de entregables.
 */
final class ProjectDeliverableController extends Controller
{
    public function __construct(
        private readonly DeliverableAcceptanceService $acceptance,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.execution.deliverables', [
            'project' => $project,
            'readiness' => $readiness,
            'deliverables' => $this->acceptance->list($project),
            'unmatchedCriteria' => $this->acceptance->unmatchedCriteria($project),
            'canEdit' => $actor->can('editDeliverables', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function present(Request $request, Project $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('editDeliverables', $project);
        $this->ensureBelongs($project, $deliverable);

        try {
            $this->acceptance->present($this->actor($request), $project, $deliverable, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.deliverables.index', $project)->with('status', 'Entregable presentado al cliente.');
    }

    public function decide(AcceptanceDecisionRequest $request, Project $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        $this->ensureBelongs($project, $deliverable);
        $validated = $request->validated();

        try {
            $this->acceptance->decide(
                $this->actor($request),
                $project,
                $deliverable,
                (string) $validated['decision'],
                (string) $validated['decided_by'],
                isset($validated['note']) ? (string) $validated['note'] : null,
                $request->ip(),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.deliverables.index', $project)->with('status', 'Decisión del cliente registrada.');
    }

    public function reopen(ReopenDeliverableRequest $request, Project $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        $this->ensureBelongs($project, $deliverable);

        try {
            $this->acceptance->reopen($this->actor($request), $project, $deliverable, (string) $request->validated('note'), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['execution' => $exception->getMessage()]);
        }

        return to_route('projects.execution.deliverables.index', $project)->with('status', 'Entregable reabierto.');
    }

    private function ensureBelongs(Project $project, ProjectDeliverable $deliverable): void
    {
        abort_unless($deliverable->project_id === (string) $project->getKey(), 404);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
