<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Fases secuenciales obligatorias del ciclo de vida PMBOK.
 */
enum ProjectPhase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoControl = 'seguimiento_control';
    case Cierre = 'cierre';

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::Inicio,
            self::Planificacion,
            self::Ejecucion,
            self::SeguimientoControl,
            self::Cierre,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $phase): string => $phase->value,
            self::ordered(),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::SeguimientoControl => 'Seguimiento y control',
            self::Cierre => 'Cierre',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Inicio => 1,
            self::Planificacion => 2,
            self::Ejecucion => 3,
            self::SeguimientoControl => 4,
            self::Cierre => 5,
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Inicio => self::Planificacion,
            self::Planificacion => self::Ejecucion,
            self::Ejecucion => self::SeguimientoControl,
            self::SeguimientoControl => self::Cierre,
            self::Cierre => null,
        };
    }

    public function previous(): ?self
    {
        return match ($this) {
            self::Inicio => null,
            self::Planificacion => self::Inicio,
            self::Ejecucion => self::Planificacion,
            self::SeguimientoControl => self::Ejecucion,
            self::Cierre => self::SeguimientoControl,
        };
    }
}
