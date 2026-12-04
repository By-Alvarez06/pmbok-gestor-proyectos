<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\EarnedValueService;
use App\Services\PerformanceMeasurementService;
use App\Services\PhaseEngineService;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado del seguimiento y control: valor ganado a una fecha de corte.
 */
final class ProjectControlController extends Controller
{
    public function __construct(
        private readonly EarnedValueService $earnedValue,
        private readonly PerformanceMeasurementService $measurements,
        private readonly PhaseEngineService $phaseEngine,
    ) {}

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        /** @var User $actor */
        $actor = $request->user();
        $readiness = $this->phaseEngine->evaluate($project);
        $hasPending = $readiness->pendingTransition !== null;
        [$cutoff, $cutoffError] = $this->cutoff($request->query('corte'));
        $values = $this->earnedValue->measure($project, $cutoff);

        return view('projects.control.show', [
            'project' => $project,
            'readiness' => $readiness,
            'cutoff' => $cutoff,
            'cutoffError' => $cutoffError,
            'values' => $values,
            'cpiText' => $this->earnedValue->explain('cpi', $values['cpi'] ?? null, $values['cpi_status'] ?? null),
            'spiText' => $this->earnedValue->explain('spi', $values['spi'] ?? null, $values['spi_status'] ?? null),
            'measurements' => $this->measurements->list($project),
            'canEdit' => $actor->can('editControl', $project) && ! $hasPending,
            'hasPendingTransition' => $hasPending,
        ]);
    }

    /**
     * Fecha de corte pedida: válida y no futura, o hoy con el motivo del error.
     *
     * @return array{0: CarbonImmutable, 1: string|null}
     */
    private function cutoff(mixed $requested): array
    {
        $today = CarbonImmutable::today();
        if (! is_string($requested) || $requested === '') {
            return [$today, null];
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $requested);
        } catch (InvalidFormatException) {
            $date = null;
        }

        if (! $date instanceof CarbonImmutable || $date->format('Y-m-d') !== $requested) {
            return [$today, 'La fecha de corte no es válida; se muestra la de hoy.'];
        }

        if ($date->greaterThan($today)) {
            return [$today, 'La fecha de corte no puede ser futura; se muestra la de hoy.'];
        }

        return [$date, null];
    }
}
