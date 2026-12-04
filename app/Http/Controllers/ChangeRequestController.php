<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ChangeRequestStatus;
use App\Enums\ChangeRequestType;
use App\Enums\PlanSection;
use App\Http\Requests\ChangeDecisionRequest;
use App\Http\Requests\ChangeItemRequest;
use App\Http\Requests\ChangeRequestRequest;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\BaselineService;
use App\Services\ChangeRequestService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de las solicitudes de cambio y su decisión.
 */
final class ChangeRequestController extends Controller
{
    public function __construct(
        private readonly ChangeRequestService $changes,
        private readonly BaselineService $baseline,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.control.changes', [
            'project' => $project,
            'readiness' => $readiness,
            'requests' => $this->changes->list($project),
            'types' => ChangeRequestType::cases(),
            'canEdit' => $this->actor($request)->can('editControl', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function show(Request $request, Project $project, ChangeRequest $change): View
    {
        Gate::authorize('view', $project);
        $this->ensureBelongs($project, $change);

        $actor = $this->actor($request);
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $current = $this->baseline->current($project);

        return view('projects.control.change', [
            'project' => $project,
            'readiness' => $readiness,
            'change' => $change,
            'items' => $this->itemsFor($change->type, $current),
            'approach' => (string) ($current['approach'] ?? ''),
            'priorities' => PlanSection::PRIORITIES,
            'categories' => PlanSection::BUDGET_CATEGORIES,
            'isDraft' => $change->status === ChangeRequestStatus::Borrador,
            'canEdit' => $actor->can('editControl', $project) && ! $hasPending,
            'canDecide' => $actor->can('decideChange', $project) && ! $hasPending && $change->status === ChangeRequestStatus::Pendiente,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function store(ChangeRequestRequest $request, Project $project): RedirectResponse
    {
        try {
            $change = $this->changes->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', 'Solicitud creada en borrador. Agrega los cambios propuestos.');
    }

    public function update(ChangeRequestRequest $request, Project $project, ChangeRequest $change): RedirectResponse
    {
        $this->ensureBelongs($project, $change);

        try {
            $this->changes->update($this->actor($request), $project, $change, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', 'Solicitud actualizada.');
    }

    public function destroy(Request $request, Project $project, ChangeRequest $change): RedirectResponse
    {
        Gate::authorize('editControl', $project);
        $this->ensureBelongs($project, $change);

        try {
            $this->changes->delete($this->actor($request), $project, $change, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.index', $project)->with('status', 'Solicitud eliminada.');
    }

    public function addItem(ChangeItemRequest $request, Project $project, ChangeRequest $change): RedirectResponse
    {
        $this->ensureBelongs($project, $change);

        try {
            $this->changes->addChange($this->actor($request), $project, $change, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', 'Cambio agregado a la solicitud.');
    }

    public function removeItem(Request $request, Project $project, ChangeRequest $change, int $index): RedirectResponse
    {
        Gate::authorize('editControl', $project);
        $this->ensureBelongs($project, $change);

        try {
            $this->changes->removeChange($this->actor($request), $project, $change, $index, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', 'Cambio quitado de la solicitud.');
    }

    public function submit(Request $request, Project $project, ChangeRequest $change): RedirectResponse
    {
        Gate::authorize('editControl', $project);
        $this->ensureBelongs($project, $change);

        try {
            $this->changes->submit($this->actor($request), $project, $change, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', 'Solicitud enviada a decisión del Superadmin.');
    }

    public function decide(ChangeDecisionRequest $request, Project $project, ChangeRequest $change): RedirectResponse
    {
        $this->ensureBelongs($project, $change);
        $actor = $this->actor($request);
        $note = $request->validated('note');
        $note = is_string($note) ? $note : null;

        try {
            if ($request->validated('decision') === 'aprobada') {
                $this->changes->approve($actor, $project, $change, $note, $request->ip());
                $message = 'Solicitud aprobada: se creó una nueva versión de la línea base.';
            } else {
                $this->changes->reject($actor, $project, $change, (string) $note, $request->ip());
                $message = 'Solicitud rechazada.';
            }
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.changes.show', [$project, $change])->with('status', $message);
    }

    /**
     * Elementos de la línea base vigente que la solicitud puede modificar, según su tipo.
     *
     * @param  array<string, mixed>|null  $current
     * @return list<array<string, mixed>>
     */
    private function itemsFor(ChangeRequestType $type, ?array $current): array
    {
        $items = match ($type) {
            ChangeRequestType::Alcance => $current['scope'] ?? [],
            ChangeRequestType::Cronograma => $current['schedule'] ?? [],
            ChangeRequestType::Costo => $current['cost']['items'] ?? [],
        };

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    private function ensureBelongs(Project $project, ChangeRequest $change): void
    {
        abort_unless($change->project_id === (string) $project->getKey(), 404);
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
