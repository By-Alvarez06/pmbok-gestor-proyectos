<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Http\Requests\LessonRequest;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonLearnedService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de las lecciones aprendidas.
 */
final class LessonLearnedController extends Controller
{
    public function __construct(
        private readonly LessonLearnedService $lessons,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        $filter = $request->query('categoria');
        $filter = is_string($filter) && LessonCategory::tryFrom($filter) !== null ? $filter : null;
        $editId = $request->query('editar');
        $all = $this->lessons->list($project);

        return view('projects.control.lessons', [
            'project' => $project,
            'readiness' => $readiness,
            'lessons' => $this->lessons->list($project, $filter),
            'total' => count($all),
            'filter' => $filter,
            'categories' => LessonCategory::cases(),
            'domains' => PerformanceDomain::cases(),
            'editing' => collect($all)->first(static fn (LessonLearned $lesson): bool => is_string($editId) && (string) $lesson->getKey() === $editId),
            'canEdit' => $this->actor($request)->can('editExecution', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function store(LessonRequest $request, Project $project): RedirectResponse
    {
        try {
            $this->lessons->create($this->actor($request), $project, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.lessons.index', $project)->with('status', 'Lección registrada.');
    }

    public function update(LessonRequest $request, Project $project, LessonLearned $lesson): RedirectResponse
    {
        abort_unless($lesson->project_id === (string) $project->getKey(), 404);

        try {
            $this->lessons->update($this->actor($request), $project, $lesson, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.lessons.index', $project)->with('status', 'Lección actualizada.');
    }

    public function destroy(Request $request, Project $project, LessonLearned $lesson): RedirectResponse
    {
        Gate::authorize('editExecution', $project);
        abort_unless($lesson->project_id === (string) $project->getKey(), 404);

        try {
            $this->lessons->delete($this->actor($request), $project, $lesson, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.lessons.index', $project)->with('status', 'Lección eliminada.');
    }

    private function actor(Request $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }
}
