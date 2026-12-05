<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\MovementRequest;
use App\Http\Requests\SatisfactionRequest;
use App\Http\Requests\TrainingRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ScorecardDataService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Captura manual de datos de cliente y aprendizaje del CMI (spec 010, US6).
 */
final class ScorecardDataController extends Controller
{
    public function __construct(private readonly ScorecardDataService $data) {}

    public function satisfaction(SatisfactionRequest $request, Project $project): RedirectResponse
    {
        return $this->run($project, fn (User $actor) => $this->data->recordSatisfaction(
            $actor, $project, (int) $request->validated('score'), (string) $request->validated('date'),
            $request->validated('comment'), $request->ip(),
        ), 'Valoración registrada.');
    }

    public function training(TrainingRequest $request, Project $project): RedirectResponse
    {
        return $this->run($project, fn (User $actor) => $this->data->recordTraining(
            $actor, $project, (float) $request->validated('hours'), (string) $request->validated('date'),
            (string) $request->validated('description'), $request->ip(),
        ), 'Capacitación registrada.');
    }

    public function movement(MovementRequest $request, Project $project): RedirectResponse
    {
        return $this->run($project, fn (User $actor) => $this->data->recordMovement(
            $actor, $project, (string) $request->validated('type'), (string) $request->validated('person'),
            (string) $request->validated('date'), $request->ip(),
        ), 'Movimiento de equipo registrado.');
    }

    public function destroy(Request $request, Project $project, string $kind, string $record): RedirectResponse
    {
        Gate::authorize('editScorecardData', $project);

        return $this->run($project, fn (User $actor) => $this->data->delete($actor, $project, $kind, $record, $request->ip()), 'Registro eliminado.');
    }

    private function run(Project $project, callable $action, string $message): RedirectResponse
    {
        /** @var User $actor */
        $actor = request()->user();

        try {
            $action($actor);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['scorecard' => $exception->getMessage()]);
        }

        return to_route('projects.cmi.show', $project)->with('status', $message);
    }
}
