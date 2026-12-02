<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Representación puntual e inmutable del estado operativo general del sistema.
 */
final readonly class SystemHealthStatus
{
    public string $overallStatus;

    public CarbonImmutable $checkedAt;

    public string $appVersion;

    public string $environment;

    /** @var list<ServiceCheckResult> */
    public array $checks;

    /**
     * @param  list<ServiceCheckResult>  $checks
     */
    public function __construct(
        string $overallStatus,
        CarbonImmutable $checkedAt,
        string $appVersion,
        string $environment,
        array $checks,
    ) {
        if (! in_array($overallStatus, ['operational', 'degraded'], true)) {
            throw new InvalidArgumentException('El estado general debe ser operational o degraded.');
        }

        if (trim($appVersion) === '' || trim($environment) === '') {
            throw new InvalidArgumentException('La versión y el entorno son obligatorios.');
        }

        if (count($checks) < 2) {
            throw new InvalidArgumentException('Se requieren al menos dos comprobaciones de componentes.');
        }

        $this->overallStatus = $overallStatus;
        $this->checkedAt = $checkedAt;
        $this->appVersion = $appVersion;
        $this->environment = $environment;
        $this->checks = $checks;
    }

    public function isOperational(): bool
    {
        return $this->overallStatus === 'operational';
    }

    /**
     * Convierte el estado al contrato JSON del endpoint /health.
     *
     * @return array{
     *     status: string,
     *     checked_at: string,
     *     version: string,
     *     environment: string,
     *     checks: array<string, array<string, int|string|null>>
     * }
     */
    public function toHealthArray(): array
    {
        $indexedChecks = [];
        foreach ($this->checks as $check) {
            $indexedChecks[$check->name] = $check->toArray();
        }

        return [
            'status' => $this->overallStatus,
            'checked_at' => $this->checkedAt->toIso8601ZuluString(),
            'version' => $this->appVersion,
            'environment' => $this->environment,
            'checks' => $indexedChecks,
        ];
    }
}
