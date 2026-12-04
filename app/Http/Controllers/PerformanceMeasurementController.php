<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\MeasurementRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\PerformanceMeasurementService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * Controlador delgado de las mediciones guardadas de valor ganado.
 */
final class PerformanceMeasurementController extends Controller
{
    public function __construct(private readonly PerformanceMeasurementService $measurements) {}

    public function store(MeasurementRequest $request, Project $project): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $cutoff = (string) $request->validated('cutoff_date');

        try {
            $this->measurements->record($actor, $project, CarbonImmutable::parse($cutoff), $request->ip());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['control' => $exception->getMessage()]);
        }

        return to_route('projects.control.show', [$project, 'corte' => $cutoff])->with('status', 'Medición registrada.');
    }
}
