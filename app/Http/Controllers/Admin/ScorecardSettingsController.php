<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Services\ScorecardSettingsService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Metas y umbrales configurables de los indicadores del CMI (spec 010, US2).
 */
final class ScorecardSettingsController extends Controller
{
    public function __construct(private readonly ScorecardSettingsService $settings) {}

    public function index(): View
    {
        Gate::authorize('manageScorecard', Project::class);

        return view('admin.scorecard.index', ['definitions' => $this->settings->all()]);
    }

    public function update(Request $request, string $key): RedirectResponse
    {
        Gate::authorize('manageScorecard', Project::class);
        /** @var User $actor */
        $actor = $request->user();

        $values = $request->validate([
            'target' => ['required', 'numeric'],
            'warning' => ['required', 'numeric'],
            'critical' => ['required', 'numeric'],
        ], [
            'target.required' => 'Indica la meta.', 'target.numeric' => 'La meta debe ser un número.',
            'warning.required' => 'Indica el umbral ámbar.', 'warning.numeric' => 'El umbral ámbar debe ser un número.',
            'critical.required' => 'Indica el umbral rojo.', 'critical.numeric' => 'El umbral rojo debe ser un número.',
        ]);

        try {
            $definition = $this->settings->update($actor, $key, $values, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['scorecard' => $exception->getMessage()]);
        }

        return to_route('admin.scorecard.index')->with('status', 'Umbrales de «'.$definition->name.'» actualizados.');
    }

    public function reset(Request $request, string $key): RedirectResponse
    {
        Gate::authorize('manageScorecard', Project::class);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $definition = $this->settings->reset($actor, $key, $request->ip());
        } catch (DomainException $exception) {
            return back()->withErrors(['scorecard' => $exception->getMessage()]);
        }

        return to_route('admin.scorecard.index')->with('status', '«'.$definition->name.'» restablecido a sus valores por defecto.');
    }
}
