<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RiskLevel;
use App\Enums\RiskTrackingStatus;
use App\Http\Requests\RiskStatusRequest;
use App\Http\Requests\RiskTrackingRequest;
use App\Models\ChangeRequest;
use App\Models\Incident;
use App\Models\Project;
use App\Models\RiskTracking;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\RiskTrackingService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del seguimiento de riesgos.
 */
final class RiskTrackingController extends Controller
{
    public function __construct(
        private readonly RiskTrackingService $risks,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $actor = $this->actor($request);
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $canEdit = $actor->can('editControl', $project) && ! $hasPending;

        if ($canEdit) {
            $this->risks->ensureForProject($actor, $project, $request->ip());
        }

        $id = (string) $project->getKey();
        $incidents = Incident::query()->where('project_id', $id)->orderBy('_id')->pluck('title', 'id')->all();
        $changes = ChangeRequest::query()->where('project_id', $id)->orderBy('_id')->pluck('title', 'id')->all();

        return view('projects.control.risks', [
            'project' => $project,
            'readiness' => $readiness,
            'risks' => $this->risks->list($project),
            'statuses' => RiskTrackingStatus::cases(),
            'incidents' => $incidents,
            'changes' => $changes,
            'levelOf' => static fn (RiskTracking $risk): ?RiskLevel => $risk->probability !== null && $risk->impact !== null ? RiskLevel::fromSeverity($risk->probability * $risk->impact) : null,
            'canEdit' => $canEdit,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function store(RiskTrackingRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->risks->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.risks.index', $project)->with('status', 'Riesgo registrado.');
    }

    public function status(RiskStatusRequest $request, Project $project, RiskTracking $tracking): RedirectResponse
    {
        abort_unless($tracking->project_id === (string) $project->getKey(), 404);

        try {
            $this->risks->changeStatus($this->actor($request), $project, $tracking, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.risks.index', $project)->with('status', 'Estado del riesgo actualizado.');
    }

    public function destroy(Request $request, Project $project, RiskTracking $tracking): RedirectResponse
    {
        Gate::authorize('editControl', $project);
        abort_unless($tracking->project_id === (string) $project->getKey(), 404);

        try {
            $this->risks->delete($this->actor($request), $project, $tracking, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.risks.index', $project)->with('status', 'Riesgo eliminado.');
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
