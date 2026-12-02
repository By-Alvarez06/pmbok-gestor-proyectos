<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Resultado inmutable de la comprobación de un componente individual.
 */
final readonly class ServiceCheckResult
{
    public string $name;

    public string $label;

    public string $status;

    public string $message;

    public ?int $latencyMs;

    public function __construct(
        string $name,
        string $label,
        string $status,
        string $message,
        ?int $latencyMs = null,
    ) {
        if (! in_array($name, ['application', 'mongodb'], true)) {
            throw new InvalidArgumentException('El nombre del componente verificado no es válido.');
        }

        if (! in_array($status, ['ok', 'error'], true)) {
            throw new InvalidArgumentException('El estado del componente verificado debe ser ok o error.');
        }

        if (trim($label) === '' || trim($message) === '') {
            throw new InvalidArgumentException('La etiqueta y el mensaje de estado son obligatorios.');
        }

        if ($latencyMs !== null && $latencyMs < 0) {
            throw new InvalidArgumentException('La latencia no puede ser negativa.');
        }

        $this->name = $name;
        $this->label = $label;
        $this->status = $status;
        $this->message = $message;
        $this->latencyMs = $latencyMs;
    }

    /**
     * Convierte el resultado al formato JSON esperado por /health.
     *
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        $payload = [
            'status' => $this->status,
            'message' => $this->message,
        ];

        if ($this->name === 'mongodb') {
            $payload['latency_ms'] = $this->latencyMs;
        }

        return $payload;
    }
}
