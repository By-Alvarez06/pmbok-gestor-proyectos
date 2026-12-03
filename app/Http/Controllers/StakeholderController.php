<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\StakeholderQuadrant;
use App\Http\Requests\StakeholderRequest;
use App\Models\Project;
use App\Models\Stakeholder;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\StakeholderService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del registro de interesados del proyecto.
 */
final class StakeholderController extends Controller
{
    public function __construct(
        private readonly StakeholderService $stakeholderService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $stakeholders = Stakeholder::query()
            ->where('project_id', (string) $project->getKey())
            ->orderBy('name')
            ->get();

        return view('projects.stakeholders.index', [
            'project' => $project,
            'readiness' => $readiness,
            'stakeholders' => $stakeholders,
            'quadrants' => collect(StakeholderQuadrant::cases())
                ->mapWithKeys(fn (StakeholderQuadrant $quadrant): array => [
                    $quadrant->value => $stakeholders->filter(fn (Stakeholder $s): bool => $s->quadrant() === $quadrant)->values(),
                ]),
            'canManage' => $actor->can('manage', $project) && $readiness->pendingTransition === null,
            'hasPendingTransition' => $readiness->pendingTransition !== null,
        ]);
    }

    public function create(Project $project): View
    {
        Gate::authorize('manage', $project);

        return view('projects.stakeholders.create', ['project' => $project, 'stakeholder' => null]);
    }

    public function store(StakeholderRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->stakeholderService->create($actor, $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['initiation' => $exception->getMessage()]);
        }

        return to_route('projects.stakeholders.index', $project)->with('status', 'Interesado registrado.');
    }

    public function edit(Project $project, Stakeholder $stakeholder): View
    {
        Gate::authorize('manage', $project);
        $this->assertBelongs($project, $stakeholder);

        return view('projects.stakeholders.edit', ['project' => $project, 'stakeholder' => $stakeholder]);
    }

    public function update(StakeholderRequest $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        $this->assertBelongs($project, $stakeholder);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->stakeholderService->update($actor, $project, $stakeholder, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['initiation' => $exception->getMessage()]);
        }

        return to_route('projects.stakeholders.index', $project)->with('status', 'Interesado actualizado.');
    }

    public function destroy(Request $request, Project $project, Stakeholder $stakeholder): RedirectResponse
    {
        Gate::authorize('manage', $project);
        $this->assertBelongs($project, $stakeholder);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->stakeholderService->delete($actor, $project, $stakeholder, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['initiation' => $exception->getMessage()]);
        }

        return to_route('projects.stakeholders.index', $project)->with('status', 'Interesado eliminado.');
    }

    private function assertBelongs(Project $project, Stakeholder $stakeholder): void
    {
        abort_unless((string) $stakeholder->project_id === (string) $project->getKey(), 404);
    }
}
