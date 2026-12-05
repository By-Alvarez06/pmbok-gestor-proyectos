<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IndicatorStatus;
use App\Support\Scorecard\IndicatorDefinition;

/**
 * Evaluación pura (sin acceso a datos) del semáforo y la tendencia de un indicador (spec 010).
 */
final class ScorecardEvaluator
{
    public function status(IndicatorDefinition $definition, ?float $value): IndicatorStatus
    {
        if ($value === null) {
            return IndicatorStatus::SinDatos;
        }

        if ($definition->higherIsBetter()) {
            return match (true) {
                $value >= $definition->warning => IndicatorStatus::Verde,
                $value >= $definition->critical => IndicatorStatus::Ambar,
                default => IndicatorStatus::Rojo,
            };
        }

        return match (true) {
            $value <= $definition->warning => IndicatorStatus::Verde,
            $value <= $definition->critical => IndicatorStatus::Ambar,
            default => IndicatorStatus::Rojo,
        };
    }

    /**
     * Coherencia de meta y umbrales por nombre de campo; vacío si son válidos.
     *
     * @return array<string, string>
     */
    public function coherenceErrors(string $direction, float $target, float $warning, float $critical): array
    {
        if ($direction === 'higher') {
            if ($warning > $target) {
                return ['warning' => 'El umbral ámbar no puede superar la meta.'];
            }

            return $critical > $warning ? ['critical' => 'El umbral rojo no puede ser mejor que el ámbar.'] : [];
        }

        if ($warning < $target) {
            return ['warning' => 'El umbral ámbar no puede ser mejor que la meta.'];
        }

        return $critical < $warning ? ['critical' => 'El umbral rojo no puede ser mejor que el ámbar.'] : [];
    }

    /**
     * Tendencia de una serie ordenada por fecha: «Mejora», «Estable», «Empeora» o «Sin historial suficiente».
     *
     * @param  list<array{date: string, value: float}>  $series
     * @return array{0: string, 1: float|null}
     */
    public function trend(IndicatorDefinition $definition, array $series): array
    {
        if (count($series) < 2) {
            return ['Sin historial suficiente', null];
        }

        $last = $series[count($series) - 1]['value'];
        $previous = $series[count($series) - 2]['value'];
        $delta = round($last - $previous, 4);
        $tolerance = max(0.01, abs($previous) * 0.02);

        if (abs($delta) <= $tolerance) {
            return ['Estable', $delta];
        }

        $better = $definition->higherIsBetter() ? $delta > 0 : $delta < 0;

        return [$better ? 'Mejora' : 'Empeora', $delta];
    }
}
