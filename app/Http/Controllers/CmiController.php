<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CmiService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador delgado de los cuadros de mando (solo lectura).
 */
final class CmiController extends Controller
{
    public function __construct(private readonly CmiService $cmiService) {}

    public function project(Project $project): View
    {
        Gate::authorize('view', $project);

        return view('cmi.project', ['cmi' => $this->cmiService->forProject($project)]);
    }

    public function portfolio(): View
    {
        Gate::authorize('viewPortfolioCmi', Project::class);

        return view('cmi.portfolio', ['cmi' => $this->cmiService->forPortfolio()]);
    }
}
