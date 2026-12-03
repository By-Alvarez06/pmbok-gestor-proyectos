<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CharterDecisionType;
use App\Enums\CharterStatus;
use App\Http\Requests\RecordSponsorDecisionRequest;
use App\Http\Requests\SaveProjectCharterRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\ProjectCharterService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del acta de constitución y de la decisión del sponsor.
 */
final class ProjectCharterController extends Controller
{
    public function __construct(
        private readonly ProjectCharterService $charterService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $charter = $this->charterService->findFor($project);
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.charter.show', [
            'project' => $project,
            'readiness' => $readiness,
            'charter' => $charter,
            'values' => $charter ?? $this->charterService->draftDefaults($project),
            'missingFields' => $this->charterService->missingFields($charter ?? []),
            'canEdit' => $actor->can('editCharter', $project) && ! $hasPending,
            'canDecide' => $actor->can('recordSponsorDecision', $project)
                && ! $hasPending
                && $charter?->status === CharterStatus::ListaParaAprobacion,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function update(SaveProjectCharterRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $version = isset($validated['version']) ? (int) $validated['version'] : null;

        try {
            $charter = $this->charterService->save(
                actor: $actor,
                project: $project,
                data: $validated,
                version: $version,
                confirmVoidApproval: (bool) $validated['confirm_void_approval'],
                ipAddress: $request->ip(),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['initiation' => $exception->getMessage()]);
        }

        $message = $charter->status === CharterStatus::ListaParaAprobacion
            ? 'Acta guardada y lista para la aprobación del sponsor.'
            : 'Borrador del acta guardado. Completa los campos obligatorios pendientes para enviarla a aprobación.';

        return to_route('projects.charter.show', $project)->with('status', $message);
    }

    public function decide(RecordSponsorDecisionRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $approve = $validated['decision'] === 'aprobar';

        try {
            $this->charterService->decide(
                actor: $actor,
                project: $project,
                type: $approve ? CharterDecisionType::Aprobada : CharterDecisionType::Devuelta,
                version: (int) $validated['version'],
                sponsorName: (string) $validated['sponsor_name'],
                decidedOn: CarbonImmutable::parse((string) $validated['decided_on'], 'UTC'),
                comment: (string) $validated['comment'],
                ipAddress: $request->ip(),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['initiation' => $exception->getMessage()]);
        }

        return to_route('projects.charter.show', $project)->with('status', $approve
            ? 'Aprobación del sponsor registrada. El presupuesto y las fechas se copiaron al proyecto.'
            : 'Acta devuelta al gerente con observaciones.');
    }
}
