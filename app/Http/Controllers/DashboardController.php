<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CharterStatus;
use App\Enums\PhaseTransitionStatus;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador del panel inicial autenticado según rol.
 */
final class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $pendingTransitionsCount = $user->isSuperadmin()
            ? PhaseTransition::query()
                ->where('status', PhaseTransitionStatus::Pendiente->value)
                ->count()
            : 0;

        $pendingCharters = $user->isSuperadmin()
            ? ProjectCharter::query()
                ->where('status', CharterStatus::ListaParaAprobacion->value)
                ->orderBy('updated_at')
                ->get()
            : collect();
        $charterProjects = Project::query()
            ->whereIn('_id', $pendingCharters->pluck('project_id')->all())
            ->get()
            ->keyBy(fn (Project $project): string => (string) $project->getKey());

        return view('dashboard', [
            'user' => $user,
            'pendingTransitionsCount' => $pendingTransitionsCount,
            'pendingCharters' => $pendingCharters,
            'charterProjects' => $charterProjects,
        ]);
    }
}
