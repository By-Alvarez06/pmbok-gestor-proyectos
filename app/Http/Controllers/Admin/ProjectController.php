<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectPortfolioService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado para alta, edición maestra y reasignación de gerente del portafolio PMO.
 */
final class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectPortfolioService $portfolioService,
    ) {}

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('admin.projects.create', [
            'managers' => $this->activeManagers(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, manager_id: string, summary?: ?string, planned_start_date?: ?string, planned_budget?: float|int|string|null} $validated */
        $validated = $request->validated();

        try {
            $project = $this->portfolioService->create($actor, $validated, $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['manager_id' => $exception->getMessage()]);
        }

        return to_route('projects.show', $project)
            ->with('status', 'Proyecto '.$project->code.' registrado correctamente en la fase Inicio.');
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        return view('admin.projects.edit', [
            'project' => $project,
            'managers' => $this->activeManagers(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, name: string, manager_id: string, summary?: ?string, planned_start_date?: ?string, planned_budget?: float|int|string|null} $validated */
        $validated = $request->validated();

        try {
            $updated = $this->portfolioService->update($actor, $project, $validated, $request->ip());
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['project' => $exception->getMessage()]);
        }

        return to_route('projects.index')
            ->with('status', 'Proyecto '.$updated->code.' actualizado correctamente.');
    }

    /**
     * @return Collection<int, User>
     */
    private function activeManagers(): Collection
    {
        return User::query()
            ->where('role', UserRole::Administrador->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
