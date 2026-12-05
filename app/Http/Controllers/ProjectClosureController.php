<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\ClosureConditions;
use App\Services\ClosureDeliverableSync;
use App\Services\PhaseEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del cierre: condiciones para cerrar el proyecto.
 */
final class ProjectClosureController extends Controller
{
    public function __construct(
        private readonly ClosureConditions $conditions,
        private readonly ClosureDeliverableSync $sync,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;

        return view('projects.closure.show', [
            'project' => $project,
            'readiness' => $readiness,
            'result' => $this->conditions->evaluate($project),
            'deliverableStates' => $this->sync->completeness($project),
            'canEdit' => $actor->can('editClosure', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }
}
