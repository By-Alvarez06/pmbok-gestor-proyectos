<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de una solicitud de cambio.
 */
enum ChangeRequestStatus: string
{
    case Borrador = 'borrador';
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Pendiente => 'Pendiente de decisión',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
        };
    }

    public function isResolved(): bool
    {
        return $this === self::Aprobada || $this === self::Rechazada;
    }
}
