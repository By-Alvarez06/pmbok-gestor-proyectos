<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RequestPhaseTransitionRequest;
use App\Http\Requests\ReviewPhaseTransitionRequest;
use App\Http\Requests\RollbackPhaseRequest;
use App\Http\Requests\ToggleProjectDeliverableRequest;
use App\Models\PhaseDeliverableTemplate;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Controlador delgado para entregables de fase y transiciones formales del ciclo de vida.
 */
final class ProjectPhaseController extends Controller
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function toggleDeliverable(
        ToggleProjectDeliverableRequest $request,
        Project $project,
        PhaseDeliverableTemplate $template,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{completed: bool, evidence_note?: ?string} $validated */
        $validated = $request->validated();

        try {
            $this->phaseEngineService->toggleDeliverable(
                actor: $actor,
                project: $project,
                template: $template,
                completed: (bool) $validated['completed'],
                evidenceNote: $validated['evidence_note'] ?? null,
                ipAddress: $request->ip(),
            );
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['transition' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Estado del entregable «'.$template->name.'» actualizado.');
    }

    public function requestTransition(RequestPhaseTransitionRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{comment: string} $validated */
        $validated = $request->validated();

        try {
            $this->phaseEngineService->requestTransition($actor, $project, $validated['comment'], $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['transition' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Solicitud de paso de fase enviada para aprobación de la PMO.');
    }

    public function approveTransition(
        ReviewPhaseTransitionRequest $request,
        Project $project,
        PhaseTransition $transition,
    ): RedirectResponse {
        if ($transition->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{comment: string} $validated */
        $validated = $request->validated();

        try {
            $this->phaseEngineService->approveTransition($actor, $transition, $validated['comment'], $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['transition' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Transición de fase aprobada formalmente.');
    }

    public function rejectTransition(
        ReviewPhaseTransitionRequest $request,
        Project $project,
        PhaseTransition $transition,
    ): RedirectResponse {
        if ($transition->project_id !== (string) $project->getKey()) {
            abort(404);
        }

        /** @var User $actor */
        $actor = $request->user();

        /** @var array{comment: string} $validated */
        $validated = $request->validated();

        try {
            $this->phaseEngineService->rejectTransition($actor, $transition, $validated['comment'], $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['transition' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Solicitud de paso rechazada con observaciones.');
    }

    public function rollback(RollbackPhaseRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{comment: string} $validated */
        $validated = $request->validated();

        try {
            $this->phaseEngineService->rollbackPhase($actor, $project, $validated['comment'], $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['transition' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Se registró el retroceso excepcional a la fase anterior.');
    }
}
