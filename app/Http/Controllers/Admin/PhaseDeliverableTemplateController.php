<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PerformanceDomain;
use App\Enums\ProjectPhase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDeliverableTemplateRequest;
use App\Http\Requests\Admin\UpdateDeliverableTemplateRequest;
use App\Models\PhaseDeliverableTemplate;
use App\Models\User;
use App\Services\DeliverableCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controlador administrativo del catálogo de entregables por fase PMBOK 7.
 */
final class PhaseDeliverableTemplateController extends Controller
{
    public function __construct(
        private readonly DeliverableCatalogService $catalogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PhaseDeliverableTemplate::class);

        $rawPhase = $request->query('phase', '');
        $phase = is_string($rawPhase) && in_array($rawPhase, ProjectPhase::values(), true) ? $rawPhase : '';

        $rawRequired = $request->query('required', '');
        $required = is_string($rawRequired) && in_array($rawRequired, ['yes', 'no'], true) ? $rawRequired : '';

        $rawStatus = $request->query('status', '');
        $status = is_string($rawStatus) && in_array($rawStatus, ['active', 'inactive'], true) ? $rawStatus : '';

        $query = PhaseDeliverableTemplate::query()
            ->orderBy('phase')
            ->orderBy('sort_order');

        if ($phase !== '') {
            $query->where('phase', $phase);
        }

        if ($required === 'yes') {
            $query->where('is_required', true);
        } elseif ($required === 'no') {
            $query->where('is_required', false);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('admin.deliverables.index', [
            'templates' => $query->paginate(20)->withQueryString(),
            'phases' => ProjectPhase::ordered(),
            'filters' => [
                'phase' => $phase,
                'required' => $required,
                'status' => $status,
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', PhaseDeliverableTemplate::class);

        return view('admin.deliverables.create', [
            'phases' => ProjectPhase::ordered(),
            'domains' => PerformanceDomain::cases(),
        ]);
    }

    public function store(StoreDeliverableTemplateRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, phase: string, name: string, description?: ?string, performance_domains: list<string>, is_required: bool, sort_order: int|string} $validated */
        $validated = $request->validated();

        $template = $this->catalogService->create($actor, $validated, $request->ip());

        return to_route('admin.deliverables.index')
            ->with('status', 'Entregable '.$template->name.' agregado correctamente.');
    }

    public function edit(PhaseDeliverableTemplate $template): View
    {
        Gate::authorize('update', $template);

        return view('admin.deliverables.edit', [
            'template' => $template,
            'phases' => ProjectPhase::ordered(),
            'domains' => PerformanceDomain::cases(),
        ]);
    }

    public function update(UpdateDeliverableTemplateRequest $request, PhaseDeliverableTemplate $template): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        /** @var array{code: string, phase: string, name: string, description?: ?string, performance_domains: list<string>, is_required: bool, sort_order: int|string} $validated */
        $validated = $request->validated();

        $updated = $this->catalogService->update($actor, $template, $validated, $request->ip());

        return to_route('admin.deliverables.index')
            ->with('status', 'Entregable '.$updated->name.' actualizado correctamente.');
    }

    public function toggleStatus(Request $request, PhaseDeliverableTemplate $template): RedirectResponse
    {
        Gate::authorize('toggleActive', $template);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->catalogService->toggleActive($actor, $template, $request->ip());
        $label = $updated->is_active ? 'activado' : 'desactivado';

        return to_route('admin.deliverables.index')
            ->with('status', 'Entregable '.$updated->name.' '.$label.' correctamente.');
    }
}
