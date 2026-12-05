<?php

declare(strict_types=1);

namespace App\Support\Scorecard;

use App\Enums\IndicatorStatus;

/**
 * Resultado calculado de un indicador para un proyecto.
 */
final readonly class IndicatorResult
{
    /**
     * @param  list<array{date: string, value: float}>  $series
     */
    public function __construct(
        public IndicatorDefinition $definition,
        public ?float $value,
        public IndicatorStatus $status,
        public string $trend,
        public ?float $delta,
        public array $series,
    ) {}

    public function display(): string
    {
        return $this->definition->format($this->value);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->definition->key,
            'perspective' => $this->definition->perspective->label(),
            'name' => $this->definition->name,
            'value' => $this->value,
            'display' => $this->display(),
            'target' => $this->definition->format($this->definition->target),
            'status' => $this->status->label(),
            'thresholds' => $this->definition->thresholdText(),
            'direction' => $this->definition->directionLabel(),
            'trend' => $this->trend,
            'series' => $this->series,
        ];
    }
}
