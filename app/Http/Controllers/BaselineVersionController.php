<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PlanSection;
use App\Models\ChangeRequest;
use App\Models\Project;
use App\Services\BaselineService;
use App\Services\PhaseEngineService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Consulta del historial de versiones de la línea base (solo lectura).
 */
final class BaselineVersionController extends Controller
{
    public function __construct(
        private readonly BaselineService $baseline,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function index(Project $project): View
    {
        Gate::authorize('view', $project);

        $versions = $this->baseline->versions($project);
        $titles = ChangeRequest::query()->where('project_id', (string) $project->getKey())->pluck('title', 'id')->all();

        return view('projects.control.baselines', [
            'project' => $project,
            'readiness' => $this->phaseEngine->evaluate($project),
            'versions' => array_reverse($versions),
            'currentNumber' => $versions === [] ? null : $versions[array_key_last($versions)]['number'],
            'titles' => $titles,
        ]);
    }

    public function show(Project $project, int $number): View
    {
        Gate::authorize('view', $project);

        $baseline = $this->baseline->version($project, $number);
        abort_if($baseline === null, 404);

        $versions = $this->baseline->versions($project);

        return view('projects.control.baseline', [
            'project' => $project,
            'readiness' => $this->phaseEngine->evaluate($project),
            'baseline' => $baseline,
            'number' => $number,
            'isCurrent' => $number === $versions[array_key_last($versions)]['number'],
            'change' => is_string($baseline['change_request_id'] ?? null) ? ChangeRequest::query()->find($baseline['change_request_id']) : null,
            'categories' => PlanSection::BUDGET_CATEGORIES,
        ]);
    }
}
