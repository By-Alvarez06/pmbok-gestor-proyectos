<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Tipos formales de transición entre fases del ciclo de vida.
 */
enum PhaseTransitionType: string
{
    case Avance = 'avance';
    case CierreFinal = 'cierre_final';
    case Retroceso = 'retroceso';

    public function label(): string
    {
        return match ($this) {
            self::Avance => 'Avance de fase',
            self::CierreFinal => 'Cierre del proyecto',
            self::Retroceso => 'Retroceso excepcional',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            self::cases(),
        );
    }
}
