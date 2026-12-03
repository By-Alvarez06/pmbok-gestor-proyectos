<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DevelopmentApproach;
use App\Enums\PlanSection;
use App\Enums\RiskLevel;
use App\Http\Requests\PlanItemRequest;
use App\Http\Requests\SetPlanApproachRequest;
use App\Models\PhaseDeliverableTemplate;
use App\Models\Project;
use App\Models\User;
use App\Services\PhaseEngineService;
use App\Services\ProjectPlanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del plan del proyecto (fase de Planificación).
 */
final class ProjectPlanController extends Controller
{
    public function __construct(
        private readonly ProjectPlanService $planService,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planService->planOrEmpty($project);
        $readiness = $this->phaseEngine->evaluate($project);
        $risksByLevel = array_fill_keys(array_map(static fn (RiskLevel $level): string => $level->value, RiskLevel::cases()), 0);
        foreach ($plan->items(PlanSection::Riesgos) as $risk) {
            $risksByLevel[RiskLevel::fromSeverity((int) ($risk['severity'] ?? 0))->value]++;
        }

        return view('projects.plan.show', [
            'project' => $project,
            'readiness' => $readiness,
            'plan' => $plan,
            'canEdit' => $this->canEdit($request, $project, $readiness->pendingTransition !== null),
            'hasPendingTransition' => $readiness->pendingTransition !== null,
            'sections' => PlanSection::cases(),
            'completeness' => $plan->completeness(),
            'templateNames' => PhaseDeliverableTemplate::query()->whereIn('code', array_keys($plan->completeness()))->pluck('name', 'code')->all(),
            'approaches' => DevelopmentApproach::cases(),
            'risksByLevel' => $risksByLevel,
            'baselineApprovedAt' => $project->closedPhaseSnapshots()['planificacion']['approved_at'] ?? null,
        ]);
    }

    public function section(Request $request, Project $project, PlanSection $section): View
    {
        Gate::authorize('view', $project);

        $plan = $this->planService->planOrEmpty($project);
        $items = $plan->items($section);
        if ($section === PlanSection::Riesgos) {
            usort($items, static fn (array $a, array $b): int => ($b['severity'] ?? 0) <=> ($a['severity'] ?? 0));
        }

        $editId = $request->query('editar');
        $editing = is_string($editId) ? collect($items)->firstWhere('id', $editId) : null;

        return view('projects.plan.section', [
            'project' => $project,
            'readiness' => $this->phaseEngine->evaluate($project),
            'plan' => $plan,
            'section' => $section,
            'fields' => $section->fields($plan),
            'items' => $items,
            'editing' => $editing,
            'canEdit' => $this->canEdit($request, $project, $this->phaseEngine->hasPendingTransition($project)),
        ]);
    }

    public function approach(SetPlanApproachRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        try {
            $this->planService->setApproach($actor, $project, DevelopmentApproach::from((string) $validated['approach']), (string) $validated['approach_rationale'], $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['plan' => $exception->getMessage()]);
        }

        return to_route('projects.plan.show', $project)->with('status', 'Enfoque de desarrollo guardado.');
    }

    public function store(PlanItemRequest $request, Project $project, PlanSection $section): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->planService->addItem($actor, $project, $section, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['plan' => $exception->getMessage()]);
        }

        return to_route('projects.plan.section', [$project, $section])->with('status', ucfirst($section->itemLabel()).' añadido.');
    }

    public function update(PlanItemRequest $request, Project $project, PlanSection $section, string $item): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->planService->updateItem($actor, $project, $section, $item, $request->validated(), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['plan' => $exception->getMessage()]);
        }

        return to_route('projects.plan.section', [$project, $section])->with('status', ucfirst($section->itemLabel()).' actualizado.');
    }

    public function destroy(Request $request, Project $project, PlanSection $section, string $item): RedirectResponse
    {
        Gate::authorize('editPlan', $project);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->planService->deleteItem($actor, $project, $section, $item, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['plan' => $exception->getMessage()]);
        }

        return to_route('projects.plan.section', [$project, $section])->with('status', ucfirst($section->itemLabel()).' eliminado.');
    }

    private function canEdit(Request $request, Project $project, bool $hasPending): bool
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor->can('editPlan', $project) && ! $hasPending;
    }
}
