<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de seguimiento de un riesgo durante el proyecto.
 */
enum RiskTrackingStatus: string
{
    case Identificado = 'identificado';
    case Vigilado = 'vigilado';
    case Mitigado = 'mitigado';
    case Materializado = 'materializado';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Identificado => 'Identificado',
            self::Vigilado => 'Vigilado',
            self::Mitigado => 'Mitigado',
            self::Materializado => 'Materializado',
            self::Cerrado => 'Cerrado',
        };
    }
}
