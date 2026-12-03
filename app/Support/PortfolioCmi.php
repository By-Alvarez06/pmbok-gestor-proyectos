<?php

declare(strict_types=1);

namespace App\Support;

/**
 * CMI calculado del portafolio completo.
 */
final readonly class PortfolioCmi
{
    /**
     * @param  array<string, int>  $byPhase  clave = valor de ProjectPhase (más 'archivado')
     * @param  list<array{manager: string, total: int, alerts: int}>  $byManager
     * @param  list<ProjectCmi>  $alerts  ordenados de más a menos grave
     */
    public function __construct(
        public int $total,
        public array $byPhase,
        public array $byManager,
        public array $alerts,
        public int $pendingTransitions,
    ) {}
}
