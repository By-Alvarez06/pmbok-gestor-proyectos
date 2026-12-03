<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\HealthStatus;

/**
 * Indicador individual del semáforo: estado, valor medido y su explicación en texto.
 */
final readonly class HealthIndicator
{
    public function __construct(
        public string $name,
        public HealthStatus $status,
        public string $value,
        public string $explanation,
    ) {}
}
