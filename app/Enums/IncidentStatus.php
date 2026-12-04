<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un incidente de ejecución.
 */
enum IncidentStatus: string
{
    case Abierto = 'abierto';
    case Resuelto = 'resuelto';

    public function label(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::Resuelto => 'Resuelto',
        };
    }
}
