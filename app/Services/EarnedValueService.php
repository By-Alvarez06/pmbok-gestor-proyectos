<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\HealthStatus;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Valor ganado (EVM) a una fecha de corte (spec 008, US1).
 *
 * PV pondera el BAC por la duración de las actividades del cronograma transcurridas a la fecha de corte; EV y AC
 * se leen de la ejecución (spec 007) sin recalcular reglas. Los índices que dividen entre cero son `null`.
 */
final class EarnedValueService
{
    public function __construct(
        private readonly BaselineService $baseline,
        private readonly ExecutionMetricsService $metrics,
    ) {}

    /**
     * @return array{baseline_version: int, bac: float, pv: float, ev: float, ac: float, cv: float, sv: float, cpi: float|null, spi: float|null, eac: float|null, etc: float|null, vac: float|null, cpi_status: string|null, spi_status: string|null}|null
     */
    public function measure(Project $project, CarbonInterface $cutoff): ?array
    {
        $baseline = $this->baseline->current($project);
        if ($baseline === null) {
            return null;
        }

        $bac = $this->baseline->costTotal($project);
        $pv = $bac * $this->plannedFraction($project, $cutoff);
        $ev = $bac * $this->metrics->weightedProgressAt($project, $cutoff) / 100;
        $ac = $this->metrics->actualCostTo($project, $cutoff);

        $cpi = $ac > 0 ? round($ev / $ac, 4) : null;
        $spi = $pv > 0 ? round($ev / $pv, 4) : null;
        $eac = $ac > 0 && $ev > 0 ? round($bac * $ac / $ev, 2) : null;
        $etc = $eac === null ? null : round($eac - $ac, 2);
        $vac = $eac === null ? null : round($bac - $eac, 2);

        return [
            'baseline_version' => (int) ($baseline['version'] ?? 1),
            'bac' => round($bac, 2),
            'pv' => round($pv, 2),
            'ev' => round($ev, 2),
            'ac' => round($ac, 2),
            'cv' => round($ev - $ac, 2),
            'sv' => round($ev - $pv, 2),
            'cpi' => $cpi,
            'spi' => $spi,
            'eac' => $eac,
            'etc' => $etc,
            'vac' => $vac,
            'cpi_status' => $this->status('cpi', $cpi),
            'spi_status' => $this->status('spi', $spi),
        ];
    }

    /**
     * Semáforo de un índice (`cpi` o `spi`) según los umbrales de `config/evm.php`; `null` si no es calculable.
     */
    public function status(string $metric, ?float $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match (true) {
            $value >= (float) config('evm.'.$metric.'.warning') => HealthStatus::Verde->value,
            $value >= (float) config('evm.'.$metric.'.critical') => HealthStatus::Ambar->value,
            default => HealthStatus::Rojo->value,
        };
    }

    /**
     * Explicación en texto del semáforo, para no depender solo del color.
     */
    public function explain(string $metric, ?float $value, ?string $status): string
    {
        $name = mb_strtoupper($metric);
        if ($value === null || $status === null) {
            return $name.' no calculable: falta el valor planificado o el costo real para dividir.';
        }

        $number = static fn (float $n): string => number_format($n, 2, '.', '');

        return sprintf(
            '%s %s: %s (verde desde %s, ámbar desde %s, rojo por debajo).',
            $name,
            $number($value),
            mb_strtolower(HealthStatus::from($status)->label()),
            $number((float) config('evm.'.$metric.'.warning')),
            $number((float) config('evm.'.$metric.'.critical')),
        );
    }

    /** Fracción del presupuesto que debería estar ganada a la fecha de corte (0 a 1). */
    private function plannedFraction(Project $project, CarbonInterface $cutoff): float
    {
        $day = CarbonImmutable::parse($cutoff->format('Y-m-d'));
        $total = 0;
        $elapsed = 0.0;

        foreach ($this->baseline->activities($project) as $activity) {
            $start = $this->date($activity['start_date'] ?? null);
            if (! $start instanceof CarbonImmutable) {
                continue;
            }

            $end = $this->date($activity['end_date'] ?? null) ?? $start;
            $duration = ! empty($activity['is_milestone']) ? 1 : max(1, (int) abs($start->diffInDays($end, false)) + 1);
            $passed = (int) $start->diffInDays($day, false) + 1;

            $total += $duration;
            $elapsed += $duration * min(1.0, max(0.0, $passed / $duration));
        }

        return $total === 0 ? 0.0 : $elapsed / $total;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
