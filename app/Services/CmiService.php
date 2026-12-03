<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HealthStatus;
use App\Enums\PhaseTransitionStatus;
use App\Enums\ProjectPhase;
use App\Models\PhaseTransition;
use App\Models\Project;
use App\Models\User;
use App\Support\HealthIndicator;
use App\Support\PortfolioCmi;
use App\Support\ProjectCmi;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Cálculo del CMI básico (spec 005): siempre desde los registros vigentes, sin almacenar nada.
 */
final class CmiService
{
    private const string NO_MANAGER = 'Sin gerente asignado';

    public function __construct(private readonly PhaseEngineService $phaseEngine) {}

    public function forProject(Project $project, ?CarbonInterface $now = null): ProjectCmi
    {
        $now ??= CarbonImmutable::now('UTC');
        $readiness = $this->phaseEngine->evaluate($project);
        $days = $this->daysInPhase($project, $now);

        $deliverables = array_map(static fn (array $item): array => [
            'name' => $item['template']->name,
            'required' => (bool) $item['template']->is_required,
            'completed' => $item['completed'],
        ], $readiness->deliverables);

        $indicators = $project->isArchived() ? [] : [
            $this->phaseTimeIndicator($days),
            $this->deliverablesIndicator($readiness->requiredCompleted, $readiness->requiredTotal, $days),
            $this->pendingRequestIndicator($readiness->pendingTransition?->requested_at, $now),
        ];

        return new ProjectCmi(
            project: $project,
            phase: $project->current_phase,
            daysInPhase: $days,
            requiredTotal: $readiness->requiredTotal,
            requiredCompleted: $readiness->requiredCompleted,
            deliverables: $deliverables,
            indicators: $indicators,
            health: $project->isArchived() ? HealthStatus::Archivado : $this->worst($indicators),
        );
    }

    public function forPortfolio(?CarbonInterface $now = null): PortfolioCmi
    {
        $now ??= CarbonImmutable::now('UTC');
        $projects = Project::query()->get();
        $managers = User::query()->whereIn('_id', $projects->pluck('manager_id')->filter()->unique()->all())->get()
            ->keyBy(static fn (User $user): string => (string) $user->getKey());

        $byPhase = array_fill_keys(array_map(static fn (ProjectPhase $phase): string => $phase->value, ProjectPhase::ordered()), 0);
        $byPhase['archivado'] = 0;
        $byManager = [];
        $alerts = [];

        foreach ($projects as $project) {
            $cmi = $this->forProject($project, $now);
            $key = $project->isArchived() ? 'archivado' : $project->current_phase->value;
            $byPhase[$key]++;

            $manager = $managers->get((string) $project->manager_id);
            $managerName = $manager instanceof User ? $manager->name : self::NO_MANAGER;
            $byManager[$managerName] ??= ['manager' => $managerName, 'total' => 0, 'alerts' => 0];
            $byManager[$managerName]['total']++;

            if ($cmi->health->hasAlert()) {
                $byManager[$managerName]['alerts']++;
                $alerts[] = $cmi;
            }
        }

        usort($alerts, static fn (ProjectCmi $a, ProjectCmi $b): int => [$b->health->severity(), $b->daysInPhase] <=> [$a->health->severity(), $a->daysInPhase]);
        ksort($byManager);

        return new PortfolioCmi(
            total: $projects->count(),
            byPhase: $byPhase,
            byManager: array_values($byManager),
            alerts: $alerts,
            pendingTransitions: PhaseTransition::query()->where('status', PhaseTransitionStatus::Pendiente->value)->count(),
        );
    }

    private function daysInPhase(Project $project, CarbonInterface $now): int
    {
        $approval = PhaseTransition::query()
            ->where('project_id', (string) $project->getKey())
            ->where('status', PhaseTransitionStatus::Aprobada->value)
            ->where('to_phase', $project->current_phase->value)
            ->orderByDesc('decided_at')
            ->first();
        $entered = $approval instanceof PhaseTransition ? $approval->decided_at : $project->getAttribute('created_at');

        return $entered instanceof CarbonInterface ? max(0, (int) $entered->diffInDays($now, true)) : 0;
    }

    private function phaseTimeIndicator(int $days): HealthIndicator
    {
        $warning = (int) config('cmi.phase_days.warning');
        $critical = (int) config('cmi.phase_days.critical');

        return new HealthIndicator(
            'Tiempo en la fase',
            $this->byThreshold($days, $warning, $critical),
            $days.' días',
            'Ámbar desde '.($warning + 1).' días y rojo desde '.($critical + 1).' días en la misma fase.',
        );
    }

    private function deliverablesIndicator(int $completed, int $total, int $days): HealthIndicator
    {
        $warning = (float) config('cmi.deliverables.warning');
        $critical = (float) config('cmi.deliverables.critical');
        $grace = (int) config('cmi.deliverables.grace_days');
        $explanation = 'Ámbar por debajo de '.(int) round($warning * 100).' % y rojo por debajo de '.(int) round($critical * 100).' % (se evalúa desde el día '.$grace.' en la fase).';

        if ($total === 0) {
            return new HealthIndicator('Entregables obligatorios', HealthStatus::Verde, 'Sin entregables obligatorios', $explanation);
        }

        $ratio = $completed / $total;
        $status = match (true) {
            $days < $grace => HealthStatus::Verde,
            $ratio < $critical => HealthStatus::Rojo,
            $ratio < $warning => HealthStatus::Ambar,
            default => HealthStatus::Verde,
        };

        return new HealthIndicator('Entregables obligatorios', $status, $completed.' de '.$total.' ('.(int) round($ratio * 100).' %)', $explanation);
    }

    private function pendingRequestIndicator(?CarbonInterface $requestedAt, CarbonInterface $now): HealthIndicator
    {
        $warning = (int) config('cmi.pending_request_days.warning');
        $critical = (int) config('cmi.pending_request_days.critical');
        $explanation = 'Ámbar desde '.($warning + 1).' días y rojo desde '.($critical + 1).' días esperando la decisión de la PMO.';

        if (! $requestedAt instanceof CarbonInterface) {
            return new HealthIndicator('Solicitud de paso de fase', HealthStatus::Verde, 'Sin solicitud pendiente', $explanation);
        }

        $days = max(0, (int) $requestedAt->diffInDays($now, true));

        return new HealthIndicator('Solicitud de paso de fase', $this->byThreshold($days, $warning, $critical), $days.' días pendiente', $explanation);
    }

    private function byThreshold(int $value, int $warning, int $critical): HealthStatus
    {
        return match (true) {
            $value > $critical => HealthStatus::Rojo,
            $value > $warning => HealthStatus::Ambar,
            default => HealthStatus::Verde,
        };
    }

    /**
     * @param  list<HealthIndicator>  $indicators
     */
    private function worst(array $indicators): HealthStatus
    {
        $worst = HealthStatus::Verde;
        foreach ($indicators as $indicator) {
            if ($indicator->status->severity() > $worst->severity()) {
                $worst = $indicator->status;
            }
        }

        return $worst;
    }
}
