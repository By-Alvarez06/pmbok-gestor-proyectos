<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\ClosureReportService;
use App\Services\PhaseEngineService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del informe final de cierre.
 */
final class ClosureReportController extends Controller
{
    public function __construct(
        private readonly ClosureReportService $reports,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.closure.report', [
            'project' => $project,
            'readiness' => $readiness,
            'report' => $this->reports->current($project),
            'canEdit' => $actor->can('editClosure', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    public function generate(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('editClosure', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->reports->generate($actor, $project, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['closure' => $exception->getMessage()]);
        }

        return to_route('projects.closure.report.show', $project)->with('status', 'Informe final generado.');
    }
}
