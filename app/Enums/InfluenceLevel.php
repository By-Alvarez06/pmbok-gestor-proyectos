<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Nivel de poder o de interés de un interesado en la matriz poder/interés.
 */
enum InfluenceLevel: string
{
    case Alto = 'alto';
    case Bajo = 'bajo';

    public function label(): string
    {
        return match ($this) {
            self::Alto => 'Alto',
            self::Bajo => 'Bajo',
        };
    }
}
