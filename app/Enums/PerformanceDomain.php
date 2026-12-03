<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ocho dominios de desempeño oficiales de la 7.ª edición del PMBOK.
 */
enum PerformanceDomain: string
{
    case Interesados = 'interesados';
    case Equipo = 'equipo';
    case EnfoqueDesarrollo = 'enfoque_desarrollo';
    case Planificacion = 'planificacion';
    case TrabajoProyecto = 'trabajo_proyecto';
    case Entrega = 'entrega';
    case Medicion = 'medicion';
    case Incertidumbre = 'incertidumbre';

    public function label(): string
    {
        return match ($this) {
            self::Interesados => 'Interesados',
            self::Equipo => 'Equipo',
            self::EnfoqueDesarrollo => 'Enfoque de desarrollo y ciclo de vida',
            self::Planificacion => 'Planificación',
            self::TrabajoProyecto => 'Trabajo del proyecto',
            self::Entrega => 'Entrega',
            self::Medicion => 'Medición',
            self::Incertidumbre => 'Incertidumbre',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $domain): string => $domain->value,
            self::cases(),
        );
    }
}
