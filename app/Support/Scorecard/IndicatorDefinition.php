<?php

declare(strict_types=1);

namespace App\Support\Scorecard;

use App\Enums\CmiPerspective;

/**
 * Definición efectiva de un indicador: catálogo más la sobrescritura del Superadmin.
 */
final readonly class IndicatorDefinition
{
    public function __construct(
        public string $key,
        public CmiPerspective $perspective,
        public string $name,
        public string $unit,
        public string $direction,
        public float $target,
        public float $warning,
        public float $critical,
        public bool $needsExecution,
        public bool $customized = false,
    ) {}

    public function higherIsBetter(): bool
    {
        return $this->direction === 'higher';
    }

    /** Valor formateado según su unidad. */
    public function format(?float $value): string
    {
        if ($value === null) {
            return 'Sin datos';
        }

        return match ($this->unit) {
            'ratio' => number_format($value, 2, ',', ''),
            'percent' => number_format($value, 1, ',', '').' %',
            'hours' => number_format($value, 1, ',', '').' h',
            'score' => number_format($value, 1, ',', '').' / 5',
            default => (string) (int) round($value),
        };
    }

    public function directionLabel(): string
    {
        return $this->higherIsBetter() ? 'Mayor es mejor' : 'Menor es mejor';
    }

    /** Explicación en texto del semáforo, para no depender solo del color. */
    public function thresholdText(): string
    {
        return $this->higherIsBetter()
            ? sprintf('Verde desde %s; ámbar desde %s; rojo por debajo.', $this->format($this->warning), $this->format($this->critical))
            : sprintf('Verde hasta %s; ámbar hasta %s; rojo por encima.', $this->format($this->warning), $this->format($this->critical));
    }
}
