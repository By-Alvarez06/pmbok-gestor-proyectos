<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipos de decisión registrados en el historial del acta de constitución.
 */
enum CharterDecisionType: string
{
    case Aprobada = 'aprobada';
    case Devuelta = 'devuelta';
    case Anulada = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Aprobada => 'Aprobada por el sponsor',
            self::Devuelta => 'Devuelta con observaciones',
            self::Anulada => 'Aprobación anulada por edición',
        };
    }
}
