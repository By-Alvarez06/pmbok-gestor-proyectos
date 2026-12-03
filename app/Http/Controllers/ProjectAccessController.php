<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProjectSummaryRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado para la consulta aislada y actualización operativa básica de proyectos.
 */
final class ProjectAccessController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        /** @var User $actor */
        $actor = $request->user();

        $projects = Project::query()
            ->visibleTo($actor)
            ->with('manager')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('projects.index', [
            'projects' => $projects,
            'isReadOnlyObserver' => $actor->isSuperadmin(),
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();

        $project->load('manager');

        return view('projects.show', [
            'project' => $project,
            'canManage' => $actor->can('manage', $project),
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
