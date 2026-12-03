<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Nivel de un riesgo según su severidad (probabilidad × impacto).
 */
enum RiskLevel: string
{
    case Bajo = 'bajo';
    case Medio = 'medio';
    case Alto = 'alto';

    public static function fromSeverity(int $severity): self
    {
        return match (true) {
            $severity >= 15 => self::Alto,
            $severity >= 8 => self::Medio,
            default => self::Bajo,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Bajo => 'Bajo',
            self::Medio => 'Medio',
            self::Alto => 'Alto',
        };
    }
}
