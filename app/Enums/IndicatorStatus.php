<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estado de un indicador del CMI completo: semáforo o «Sin datos» (no cuenta para la salud).
 */
enum IndicatorStatus: string
{
    case Verde = 'verde';
    case Ambar = 'ambar';
    case Rojo = 'rojo';
    case SinDatos = 'sin_datos';

    public function label(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Ambar => 'Ámbar',
            self::Rojo => 'Rojo',
            self::SinDatos => 'Sin datos',
        };
    }

    /** Mayor número = más grave; «Sin datos» no pesa. */
    public function severity(): int
    {
        return match ($this) {
            self::SinDatos => 0,
            self::Verde => 1,
            self::Ambar => 2,
            self::Rojo => 3,
        };
    }

    public function toHealth(): ?HealthStatus
    {
        return match ($this) {
            self::Verde => HealthStatus::Verde,
            self::Ambar => HealthStatus::Ambar,
            self::Rojo => HealthStatus::Rojo,
            self::SinDatos => null,
        };
    }
}
