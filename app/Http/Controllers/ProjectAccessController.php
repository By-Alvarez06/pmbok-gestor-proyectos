<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Http\Requests\UpdateProjectSummaryRequest;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado para la consulta aislada y actualización operativa básica de proyectos.
 */
final class ProjectAccessController extends Controller
{
    public function __construct(
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $actor */
        $actor = $request->user();

        $rawSearch = $request->query('search', '');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawPhase = $request->query('phase', '');
        $phase = is_string($rawPhase) && in_array($rawPhase, ProjectPhase::values(), true) ? $rawPhase : '';

        $rawStatus = $request->query('status', '');
        $status = is_string($rawStatus) && in_array($rawStatus, ProjectStatus::values(), true) ? $rawStatus : '';

        $rawManagerId = $request->query('manager_id', '');
        $managerId = $actor->isSuperadmin() && is_string($rawManagerId) ? trim($rawManagerId) : '';

        $query = Project::query()
            ->visibleTo($actor)
            ->with('manager')
            ->orderBy('code');

        if ($search !== '') {
            $query->where(static function ($subQuery) use ($search): void {
                $subQuery
                    ->where('code', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%');
            });
        }

        if ($phase !== '') {
            $query->where('current_phase', $phase);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($managerId !== '') {
            $query->where('manager_id', $managerId);
        }

        $managers = $actor->isSuperadmin()
            ? User::query()
                ->where('role', UserRole::Administrador->value)
                ->orderBy('name')
                ->get()
            : collect();

        return view('projects.index', [
            'projects' => $query->paginate(15)->withQueryString(),
            'isReadOnlyObserver' => $actor->isSuperadmin(),
            'canCreateProjects' => $actor->can('create', Project::class),
            'phases' => ProjectPhase::ordered(),
            'statuses' => ProjectStatus::cases(),
            'managers' => $managers,
            'filters' => [
                'search' => $search,
                'phase' => $phase,
                'status' => $status,
                'manager_id' => $managerId,
            ],
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();

        $project->load('manager');

        $readiness = $this->phaseEngineService->evaluate($project);
        $transitions = PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('requested_at')
            ->get();

        return view('projects.show', [
            'project' => $project,
            'readiness' => $readiness,
            'transitions' => $transitions,
            'canManage' => $actor->can('manage', $project),
            'canUpdateMaster' => $actor->can('update', $project),
            'canReviewTransition' => $actor->can('reviewPhaseTransition', $project),
            'canRollbackPhase' => $actor->can('rollbackPhase', $project),
        ]);
    }

    public function update(UpdateProjectSummaryRequest $request, Project $project): RedirectResponse
    {
        /** @var array{summary?: string|null} $validated */
        $validated = $request->validated();

        $project->update([
            'summary' => isset($validated['summary']) ? trim($validated['summary']) : null,
        ]);

        return to_route('projects.show', $project)
            ->with('status', 'Resumen operativo del proyecto actualizado correctamente.');
    }
}
