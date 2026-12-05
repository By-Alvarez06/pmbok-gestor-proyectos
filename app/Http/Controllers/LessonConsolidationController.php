<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmConsolidationRequest;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\User;
use App\Services\LessonConsolidationService;
use App\Services\LessonLearnedService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de la consolidación de lecciones del cierre.
 */
final class LessonConsolidationController extends Controller
{
    public function __construct(
        private readonly LessonConsolidationService $consolidations,
        private readonly LessonLearnedService $lessons,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.closure.lessons', [
            'project' => $project,
            'readiness' => $readiness,
            'lessons' => $this->lessons->list($project),
            'consolidation' => $this->consolidations->current($project),
            'isValid' => $this->consolidations->isValid($project),
            'canEdit' => $actor->can('editClosure', $project) && ! $hasPending,
            'canMaintain' => $actor->can('editLessons', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function share(Request $request, Project $project, LessonLearned $lesson): RedirectResponse
    {
        Gate::authorize('editClosure', $project);
        abort_unless($lesson->project_id === (string) $project->getKey(), 404);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->lessons->setShared($actor, $project, $lesson, $request->boolean('shared'), $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['closure' => $exception->getMessage()]);
        }

        return to_route('projects.closure.lessons.show', $project)->with('status', 'Marca de lección actualizada.');
    }

    public function confirm(ConfirmConsolidationRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->consolidations->confirm($actor, $project, (string) $request->validated('summary'), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['closure' => $exception->getMessage()]);
        }

        return to_route('projects.closure.lessons.show', $project)->with('status', 'Consolidación de lecciones confirmada.');
    }
}
